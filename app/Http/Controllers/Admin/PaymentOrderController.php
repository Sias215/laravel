<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PaymentException;
use App\Exports\PaymentOrderExport;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Payment;
use App\Services\FeeCoverage;
use App\Services\PaymentService;
use App\Services\PeriodCharge;
use App\Support\ApiResponse;
use App\Support\ChargeRule;
use App\Support\ChargeSubject;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentOrderController extends AdminController
{
    /**
     * 未缴费是有效期早于今天的对象。已缴费是有效缴费记录，删除后有效期退回缴费前。
     */
    public function index(Request $request, FeeCoverage $coverage, PeriodCharge $charges): JsonResponse
    {
        $filters = $this->orderFilters($request);

        if ($filters instanceof JsonResponse) {
            return $filters;
        }

        if ($filters['status'] === 'paid') {
            $paginator = $this->paidQuery($filters)->paginate($this->perPage($request));
            $paginator->setCollection($paginator->getCollection()->map(fn (Payment $payment) => $this->presentPayment($payment))->values());
        } else {
            $query = $this->unpaidQuery($filters, $coverage);

            if ($query === null) {
                return ApiResponse::success([
                    'list' => [],
                    'pagination' => ['current_page' => 1, 'per_page' => $this->perPage($request), 'total' => 0, 'last_page' => 1],
                ]);
            }

            $paginator = $query->paginate($this->perPage($request));
            $standard = $filters['standard'];
            $paginator->setCollection($paginator->getCollection()->map(
                fn (Model $subject) => $this->presentSubject($subject, $standard, $charges)
            )->values());
        }

        return ApiResponse::success($this->pageData($paginator));
    }

    /**
     * 按与列表相同的条件导出。
     */
    public function export(Request $request, FeeCoverage $coverage, PeriodCharge $charges): BinaryFileResponse|JsonResponse
    {
        $filters = $this->orderFilters($request);

        if ($filters instanceof JsonResponse) {
            return $filters;
        }

        if ($filters['status'] === 'paid') {
            $rows = $this->paidQuery($filters)->get()->map(fn (Payment $payment) => $this->exportLine($this->presentPayment($payment)))->all();
        } else {
            $query = $this->unpaidQuery($filters, $coverage);
            $rows = $query === null
                ? []
                : $query->get()->map(fn (Model $subject) => $this->exportLine($this->presentSubject($subject, $filters['standard'], $charges)))->all();
        }

        return Excel::download(new PaymentOrderExport($rows), $this->exportFilename($filters));
    }

    /**
     * 某个房屋、车位或门面房的当前有效期，以及可以用来缴费的收费标准。
     */
    public function unpaid(Request $request, FeeCoverage $coverage): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', Rule::in([
                FeeStandard::TYPE_HOUSE,
                FeeStandard::TYPE_VEHICLE,
                FeeStandard::TYPE_STOREFRONT,
            ])],
            'subject_id' => ['required', 'integer', 'min:1'],
        ], [
            'type.required' => '请选择类型',
            'type.in' => '类型只能是房屋、车辆或门面房',
            'subject_id.required' => '请选择缴费对象',
            'subject_id.integer' => '缴费对象不正确',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first());
        }

        $type = (string) $request->input('type');
        $subjectId = $request->integer('subject_id');
        $class = ChargeSubject::modelClass($type);
        $subject = $class === null ? null : $class::query()->find($subjectId);

        if ($subject === null) {
            return ApiResponse::error('缴费对象不存在', 404);
        }

        $validUntil = ChargeSubject::readValidity($subject);
        $today = $coverage->today();

        return ApiResponse::success([
            'subject_type' => $type,
            'subject_id' => $subjectId,
            'valid_until' => $validUntil,
            'overdue' => $validUntil === null || $validUntil < $today,
            'standards' => FeeStandard::query()
                ->where('type', $type)
                ->where('status', 1)
                ->orderBy('id')
                ->get(['id', 'name', 'charge_method']),
        ]);
    }

    /**
     * 按收费开始、结束日期和收费标准折算应收金额。
     */
    public function quote(Request $request, PeriodCharge $charges): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', Rule::in([
                FeeStandard::TYPE_HOUSE,
                FeeStandard::TYPE_VEHICLE,
                FeeStandard::TYPE_STOREFRONT,
            ])],
            'subject_id' => ['required', 'integer', 'min:1'],
            'fee_standard_id' => ['required', 'integer', 'min:1'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ], [
            'type.required' => '请选择类型',
            'type.in' => '类型只能是房屋、车辆或门面房',
            'subject_id.required' => '请选择缴费对象',
            'subject_id.integer' => '缴费对象不正确',
            'fee_standard_id.required' => '请选择收费标准',
            'fee_standard_id.integer' => '收费标准不正确',
            'period_start.required' => '请选择收费开始日期',
            'period_start.date' => '收费开始日期不正确',
            'period_end.required' => '请选择收费结束日期',
            'period_end.date' => '收费结束日期不正确',
            'period_end.after_or_equal' => '收费结束不能早于收费开始',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first());
        }

        $type = (string) $request->input('type');
        $class = ChargeSubject::modelClass($type);
        $subject = $class === null ? null : $class::query()->find($request->integer('subject_id'));

        if ($subject === null) {
            return ApiResponse::error('缴费对象不存在', 404);
        }

        $standard = FeeStandard::query()->find($request->integer('fee_standard_id'));

        if ($standard === null) {
            return ApiResponse::error('收费标准不存在', 404);
        }

        if ($standard->type !== $type) {
            return ApiResponse::error('收费标准和缴费对象类型不一致');
        }

        try {
            $amount = $charges->forPeriod(
                $standard,
                $subject,
                Carbon::parse((string) $request->input('period_start')),
                Carbon::parse((string) $request->input('period_end')),
            );
        } catch (PaymentException $exception) {
            return ApiResponse::error($exception->getMessage());
        }

        return ApiResponse::success([
            'amount' => $amount,
        ]);
    }

    /**
     * 按收费标准和月份统计。有效期覆盖到统计日的算已收，未覆盖或没有有效期的算欠费。
     * 金额都是该标准的一个月费用。未传标准时默认住宅物业费，未传月份时默认本月。
     */
    public function summary(Request $request, FeeCoverage $coverage): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'fee_standard_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'month.min' => '月份必须在 1 到 12 之间',
            'month.max' => '月份必须在 1 到 12 之间',
            'fee_standard_id.integer' => '收费标准不正确',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first());
        }

        $hasYear = $request->filled('year');
        $hasMonth = $request->filled('month');

        if ($hasYear !== $hasMonth) {
            return ApiResponse::error('请同时选择年份和月份');
        }

        $year = $hasYear ? $request->integer('year') : (int) now('Asia/Shanghai')->year;
        $month = $hasMonth ? $request->integer('month') : (int) now('Asia/Shanghai')->month;
        $standards = FeeStandard::query()->orderBy('id')->get(['id', 'name']);
        $standardId = $request->filled('fee_standard_id') ? $request->integer('fee_standard_id') : null;

        if ($standardId === null) {
            $standardId = $standards->firstWhere('name', '住宅物业费')?->id ?? $standards->first()?->id;
        }

        $standard = $standardId === null ? null : FeeStandard::query()->find($standardId);

        if ($request->filled('fee_standard_id') && $standard === null) {
            return ApiResponse::error('收费标准不存在', 404);
        }

        $totals = $standard === null
            ? ['cutoff_date' => $coverage->cutoff($year, $month), 'receivable_amount' => '0.00', 'received_amount' => '0.00', 'arrears_amount' => '0.00']
            : $coverage->summarize($standard, $year, $month);

        return ApiResponse::success([
            'year' => $year,
            'month' => $month,
            'cutoff_date' => $totals['cutoff_date'],
            'fee_standard_id' => $standard?->id,
            'fee_standard_name' => $standard?->name,
            'standards' => $standards->map(fn (FeeStandard $item) => [
                'id' => $item->id,
                'name' => $item->name,
            ])->values(),
            'receivable_amount' => $totals['receivable_amount'],
            'received_amount' => $totals['received_amount'],
            'arrears_amount' => $totals['arrears_amount'],
        ]);
    }

    /**
     * 再次打印已有收据。不改缴费记录，操作日志由审计中间件记下这次打印。
     */
    public function printReceipt(Payment $payment): JsonResponse
    {
        if ((int) $payment->status !== Payment::STATUS_VALID) {
            return ApiResponse::error('只能打印有效的缴费记录');
        }

        if ($payment->receipt_no === null || $payment->receipt_path === null || ! Storage::disk('local')->exists($payment->receipt_path)) {
            return ApiResponse::error('收据文件不存在', 404);
        }

        $payment->loadMorph('subject', [
            House::class => ['building'],
        ]);
        $summary = ChargeSubject::summary((string) $payment->subject_type, $payment->subject);
        $label = $summary['subject_label'] !== '' ? ' '.$summary['subject_label'] : '';

        return ApiResponse::success([
            'receipt_no' => $payment->receipt_no,
            'receipt_url' => route('admin.payments.receipt', $payment),
        ], '打印收据 '.$payment->receipt_no.$label);
    }

    /**
     * 删除最近一条缴费，有效期退回缴费前。
     */
    public function destroy(Payment $payment, PaymentService $payments): JsonResponse
    {
        try {
            $payments->void($payment);
        } catch (PaymentException $exception) {
            return ApiResponse::error($exception->getMessage());
        }

        return ApiResponse::success(null, '已恢复原有效期');
    }

    /**
     * @return array{status: string, type: string, start: ?Carbon, end: ?Carbon, standard: ?FeeStandard, fee_standard_name: string}|JsonResponse
     */
    private function orderFilters(Request $request): array|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => ['nullable', 'string', Rule::in(['unpaid', 'paid'])],
            'type' => ['nullable', 'string', Rule::in([
                FeeStandard::TYPE_HOUSE,
                FeeStandard::TYPE_VEHICLE,
                FeeStandard::TYPE_STOREFRONT,
            ])],
            'start_date' => ['nullable', 'date', 'required_with:end_date'],
            'end_date' => ['nullable', 'date', 'required_with:start_date', 'after_or_equal:start_date'],
            'fee_standard_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'status.in' => '订单状态不正确',
            'type.in' => '类型只能是房屋、车辆或门面房',
            'start_date.date' => '开始日期不正确',
            'start_date.required_with' => '请选择开始日期',
            'end_date.date' => '结束日期不正确',
            'end_date.required_with' => '请选择结束日期',
            'end_date.after_or_equal' => '结束日期不能早于开始日期',
            'fee_standard_id.integer' => '收费标准不正确',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first());
        }

        $standardName = '全部收费标准';
        $standard = null;

        if ($request->filled('fee_standard_id')) {
            $standard = FeeStandard::query()->find($request->integer('fee_standard_id'));

            if ($standard === null) {
                return ApiResponse::error('收费标准不存在', 404);
            }

            $standardName = $standard->name;
        }

        return [
            'status' => (string) $request->input('status', 'unpaid'),
            'type' => (string) $request->input('type', ''),
            'start' => $request->filled('start_date') ? Carbon::parse((string) $request->input('start_date'), 'Asia/Shanghai')->startOfDay() : null,
            'end' => $request->filled('end_date') ? Carbon::parse((string) $request->input('end_date'), 'Asia/Shanghai')->startOfDay() : null,
            'standard' => $standard,
            'fee_standard_name' => $standardName,
        ];
    }

    /**
     * @param  array{status: string, type: string, start: ?Carbon, end: ?Carbon, standard: ?FeeStandard, fee_standard_name: string}  $filters
     * @return Builder<Payment>
     */
    private function paidQuery(array $filters): Builder
    {
        $query = Payment::query()
            ->with('feeStandard:id,name,type')
            ->with(['subject' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    House::class => ['building'],
                ]);
            }])
            ->where('status', Payment::STATUS_VALID)
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        if ($filters['type'] !== '') {
            $query->where('subject_type', $filters['type']);
        }

        if ($filters['standard'] !== null) {
            $query->where('fee_standard_id', $filters['standard']->id);
        }

        if ($filters['start'] !== null && $filters['end'] !== null) {
            $query->whereBetween('paid_at', [
                $filters['start']->copy()->utc(),
                $filters['end']->copy()->endOfDay()->utc(),
            ]);
        }

        return $query;
    }

    /**
     * @param  array{status: string, type: string, start: ?Carbon, end: ?Carbon, standard: ?FeeStandard, fee_standard_name: string}  $filters
     * @return Builder<Model>|null
     */
    private function unpaidQuery(array $filters, FeeCoverage $coverage): ?Builder
    {
        $standard = $filters['standard'];

        if ($standard === null || ($filters['type'] !== '' && $filters['type'] !== $standard->type)) {
            return null;
        }

        $class = ChargeSubject::modelClass($standard->type);

        if ($class === null) {
            return null;
        }

        $query = $class::query()->orderBy('id');

        if ($standard->type === FeeStandard::TYPE_HOUSE) {
            $query->with('building')->where('status', 1);
        }

        if (! ChargeRule::periodic((string) $standard->charge_method)) {
            $paidIds = $coverage->paidSubjectIds($standard, $filters['start'], $filters['end']);

            if ($paidIds !== []) {
                $query->whereNotIn('id', $paidIds);
            }

            return $query;
        }

        $query->orderBy(ChargeSubject::validityAttribute($standard->type));
        $start = $filters['start']?->toDateString();
        $end = $filters['end']?->toDateString();

        return $coverage->overdue($query, ChargeSubject::validityAttribute($standard->type), $start, $end);
    }

    /**
     * @return array<string, int|string|null>
     */
    private function presentSubject(Model $subject, ?FeeStandard $standard, PeriodCharge $charges): array
    {
        $type = (string) $subject->getMorphClass();
        $summary = ChargeSubject::summary($type, $subject);
        $validUntil = ChargeSubject::readValidity($subject);

        return [
            'id' => $subject->getKey(),
            'subject_type' => $summary['subject_type'],
            'subject_type_label' => ChargeSubject::label($summary['subject_type']),
            'subject_id' => $subject->getKey(),
            'subject_label' => $summary['subject_label'],
            'name' => $summary['name'],
            'fee_name' => $standard?->name ?? '',
            'validity_label' => $validUntil ?? '—',
            'amount' => $standard === null ? null : $charges->fullMonth($standard, $subject),
            'status' => 'unpaid',
            'paid_at' => null,
        ];
    }

    /**
     * @return array<string, int|string|null>
     */
    private function presentPayment(Payment $payment): array
    {
        $summary = ChargeSubject::summary((string) $payment->subject_type, $payment->subject);
        $previous = $payment->previous_valid_until?->toDateString() ?? '—';
        $current = $payment->valid_until?->toDateString() ?? '—';

        return [
            'id' => $payment->id,
            'subject_type' => $summary['subject_type'],
            'subject_type_label' => ChargeSubject::label($summary['subject_type']),
            'subject_id' => $payment->subject_id,
            'subject_label' => $summary['subject_label'],
            'name' => $summary['name'],
            'fee_name' => $payment->feeStandard?->name ?? '',
            'validity_label' => $previous.' → '.$current,
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'status' => 'paid',
            'paid_at' => $payment->paid_at?->timezone('Asia/Shanghai')->format('Y-m-d H:i'),
        ];
    }

    /**
     * @param  array<string, int|string|null>  $row
     * @return list<int|string|null>
     */
    private function exportLine(array $row): array
    {
        return [
            $row['subject_type_label'],
            $row['subject_label'] !== '' ? $row['subject_label'] : '—',
            $row['name'] !== '' ? $row['name'] : '—',
            $row['fee_name'],
            $row['validity_label'],
            $row['amount'] ?? '',
            $row['status'] === 'paid' ? '已缴费' : '未缴费',
            $row['paid_at'] ?? '',
        ];
    }

    /**
     * @param  array{status: string, start: ?Carbon, end: ?Carbon, fee_standard_name: string}  $filters
     */
    private function exportFilename(array $filters): string
    {
        $start = $filters['start'];
        $end = $filters['end'];
        $statusText = $filters['status'] === 'paid' ? '已缴费' : '未缴费';

        if ($start === null || $end === null) {
            $name = '全部日期'.$filters['fee_standard_name'].$statusText.'账单';
        } else {
            $startText = $start->month.'月'.$start->day.'日';
            $endText = $end->day.'日';

            if ($start->year !== $end->year) {
                $startText = $start->year.'年'.$startText;
                $endText = $end->year.'年'.$end->month.'月'.$end->day.'日';
            } elseif ($start->month !== $end->month) {
                $endText = $end->month.'月'.$end->day.'日';
            }

            $name = $startText.'至'.$endText.$filters['fee_standard_name'].$statusText.'账单';
        }

        $name = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], '', $name);

        return $name.'.xlsx';
    }

    private function area(Model $subject): ?string
    {
        $area = $subject->getAttribute('area');

        return $area === null || $area === '' ? null : (string) $area;
    }
};
