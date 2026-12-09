<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PaymentException;
use App\Models\Bill;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Payment;
use App\Models\Storefront;
use App\Models\Vehicle;
use App\Services\PaymentService;
use App\Services\PeriodCharge;
use App\Support\ApiResponse;
use App\Support\ChargeSubject;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PaymentOrderController extends AdminController
{
    /**
     * 缴费订单。status=unpaid 未缴费，status=paid 已缴费。可按房屋、车辆、门面房筛选。
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => ['nullable', 'string', Rule::in([Bill::STATUS_UNPAID, Bill::STATUS_PAID])],
            'type' => ['nullable', 'string', Rule::in([
                FeeStandard::TYPE_HOUSE,
                FeeStandard::TYPE_VEHICLE,
                FeeStandard::TYPE_STOREFRONT,
            ])],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'fee_standard_id' => ['nullable', 'integer', 'min:1'],
        ], [
            'status.in' => '订单状态不正确',
            'type.in' => '类型只能是房屋、车辆或门面房',
            'month.min' => '月份必须在 1 到 12 之间',
            'month.max' => '月份必须在 1 到 12 之间',
            'fee_standard_id.integer' => '收费标准不正确',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first());
        }

        $status = (string) $request->input('status', Bill::STATUS_UNPAID);
        $query = Bill::query()
            ->with('feeStandard:id,name,type')
            ->with(['subject' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    House::class => ['building'],
                ]);
            }])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderByDesc('id');

        if ($status === Bill::STATUS_PAID) {
            $query->where('status', Bill::STATUS_PAID)
                ->whereHas('payments', function ($payment) {
                    $payment->where('payments.status', Payment::STATUS_VALID);
                });
        } else {
            $query->where('status', Bill::STATUS_UNPAID);
        }

        if ($request->filled('type')) {
            $query->where('subject_type', (string) $request->input('type'));
        }

        if ($request->filled('year')) {
            $query->where('year', $request->integer('year'));
        }

        if ($request->filled('month')) {
            $query->where('month', $request->integer('month'));
        }

        if ($request->filled('fee_standard_id')) {
            $query->where('fee_standard_id', $request->integer('fee_standard_id'));
        }

        $paginator = $query->paginate($this->perPage($request));
        $paginator->setCollection($paginator->getCollection()->map(function (Bill $bill) {
            $summary = ChargeSubject::summary($bill);

            return [
                'id' => $bill->id,
                'subject_type' => $summary['subject_type'],
                'subject_type_label' => ChargeSubject::label($summary['subject_type']),
                'subject_id' => $bill->subject_id,
                'subject_label' => $summary['subject_label'],
                'name' => $summary['name'],
                'fee_name' => $bill->feeStandard?->name ?? '',
                'year' => $bill->year,
                'month' => $bill->month,
                'amount' => number_format((float) $bill->amount, 2, '.', ''),
                'status' => $bill->status,
                'due_date' => $bill->due_date->toDateString(),
                'paid_at' => $bill->paid_at?->format('Y-m-d H:i'),
            ];
        })->values());

        return ApiResponse::success($this->pageData($paginator));
    }

    /**
     * 某个房屋、车位或门面房尚未缴费的订单。
     */
    public function unpaid(Request $request): JsonResponse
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

        if (! $this->subjectExists($type, $subjectId)) {
            return ApiResponse::error('缴费对象不存在', 404);
        }

        $bills = Bill::query()
            ->with('feeStandard:id,name,type')
            ->where('subject_type', $type)
            ->where('subject_id', $subjectId)
            ->where('status', Bill::STATUS_UNPAID)
            ->orderBy('year')
            ->orderBy('month')
            ->orderBy('id')
            ->get();

        $total = '0.00';

        foreach ($bills as $bill) {
            $total = function_exists('bcadd')
                ? bcadd($total, (string) $bill->amount, 2)
                : number_format(((float) $total) + ((float) $bill->amount), 2, '.', '');
        }

        return ApiResponse::success([
            'subject_type' => $type,
            'subject_id' => $subjectId,
            'count' => $bills->count(),
            'total_amount' => number_format((float) $total, 2, '.', ''),
            'list' => $bills,
        ]);
    }

    /**
     * 按收费开始、结束日期折算选中账单的应收金额。
     */
    public function quote(Request $request, PeriodCharge $charges): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'bill_ids' => ['required', 'array', 'min:1'],
            'bill_ids.*' => ['integer', 'distinct'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ], [
            'bill_ids.required' => '请选择账单',
            'bill_ids.array' => '账单格式不正确',
            'bill_ids.min' => '请选择账单',
            'bill_ids.*.distinct' => '账单不能重复',
            'period_start.required' => '请选择收费开始日期',
            'period_start.date' => '收费开始日期不正确',
            'period_end.required' => '请选择收费结束日期',
            'period_end.date' => '收费结束日期不正确',
            'period_end.after_or_equal' => '收费结束不能早于收费开始',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first());
        }

        $ids = array_map('intval', $request->input('bill_ids', []));
        $bills = Bill::query()->whereIn('id', $ids)->get();

        if ($bills->count() !== count(array_unique($ids))) {
            return ApiResponse::error('账单不存在');
        }

        $amount = $charges->forBills(
            $bills,
            Carbon::parse((string) $request->input('period_start')),
            Carbon::parse((string) $request->input('period_end')),
        );

        return ApiResponse::success([
            'amount' => $amount,
        ]);
    }

    /**
     * 按账期和收费标准汇总应收、已收、欠费。未传标准时默认住宅物业费，未传月份时默认本月。
     */
    public function summary(Request $request): JsonResponse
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

        $year = $hasYear ? $request->integer('year') : (int) now()->year;
        $month = $hasMonth ? $request->integer('month') : (int) now()->month;
        $standards = FeeStandard::query()->orderBy('id')->get(['id', 'name']);
        $standardId = $request->filled('fee_standard_id') ? $request->integer('fee_standard_id') : null;

        if ($standardId === null) {
            $standardId = $standards->firstWhere('name', '住宅物业费')?->id;
        }

        $standard = $standardId === null ? null : $standards->firstWhere('id', $standardId);

        if ($request->filled('fee_standard_id') && $standard === null) {
            return ApiResponse::error('收费标准不存在', 404);
        }

        $receivable = '0.00';
        $received = '0.00';

        if ($standard !== null) {
            $bills = Bill::query()
                ->where('year', $year)
                ->where('month', $month)
                ->where('fee_standard_id', $standard->id)
                ->where('status', '!=', Bill::STATUS_CANCELLED);

            $receivable = $this->money((string) ((clone $bills)->sum('amount') ?? 0));
            $received = $this->money((string) (DB::table('bill_payment')
                ->join('payments', 'payments.id', '=', 'bill_payment.payment_id')
                ->where('payments.status', Payment::STATUS_VALID)
                ->whereIn('bill_payment.bill_id', (clone $bills)->select('id'))
                ->sum('bill_payment.amount') ?? 0));
        }

        $arrearsCents = max(0, $this->toCents($receivable) - $this->toCents($received));

        return ApiResponse::success([
            'year' => $year,
            'month' => $month,
            'fee_standard_id' => $standard?->id,
            'fee_standard_name' => $standard?->name,
            'standards' => $standards->map(fn (FeeStandard $item) => [
                'id' => $item->id,
                'name' => $item->name,
            ])->values(),
            'receivable_amount' => $receivable,
            'received_amount' => $received,
            'arrears_amount' => $this->fromCents($arrearsCents),
        ]);
    }

    /**
     * 删除已缴费订单，缴费记录改为无效，账单回到未缴费。
     */
    public function destroy(Bill $bill, PaymentService $payments): JsonResponse
    {
        try {
            $payments->void($bill);
        } catch (PaymentException $exception) {
            return ApiResponse::error($exception->getMessage());
        }

        return ApiResponse::success(null, '已改为未缴费');
    }

    private function money(string $value): string
    {
        if ($value === '') {
            return '0.00';
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function toCents(string $amount): int
    {
        $money = $this->money($amount);

        if (function_exists('bcmul')) {
            return (int) bcmul($money, '100', 0);
        }

        return (int) round((float) $money * 100);
    }

    private function fromCents(int $cents): string
    {
        $cents = abs($cents);

        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function subjectExists(string $type, int $id): bool
    {
        return match ($type) {
            FeeStandard::TYPE_HOUSE => House::query()->whereKey($id)->exists(),
            FeeStandard::TYPE_VEHICLE => Vehicle::query()->whereKey($id)->exists(),
            FeeStandard::TYPE_STOREFRONT => Storefront::query()->whereKey($id)->exists(),
            default => false,
        };
    }
}
