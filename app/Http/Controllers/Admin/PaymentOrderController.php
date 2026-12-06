<?php

namespace App\Http\Controllers\Admin;

use App\Models\Bill;
use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Storefront;
use App\Models\Vehicle;
use App\Support\ApiResponse;
use App\Support\ChargeSubject;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
        ], [
            'status.in' => '订单状态不正确',
            'type.in' => '类型只能是房屋、车辆或门面房',
            'month.min' => '月份必须在 1 到 12 之间',
            'month.max' => '月份必须在 1 到 12 之间',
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
            ->where('status', $status)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('subject_type', (string) $request->input('type'));
        }

        if ($request->filled('year')) {
            $query->where('year', $request->integer('year'));
        }

        if ($request->filled('month')) {
            $query->where('month', $request->integer('month'));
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
