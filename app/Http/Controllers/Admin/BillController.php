<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BillGenerationException;
use App\Http\Requests\Admin\GenerateYearBillsRequest;
use App\Models\Bill;
use App\Models\House;
use App\Services\YearBillService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class BillController extends AdminController
{
    /**
     * 按年份和收费标准，为全部有效房屋生成 12 个月账单。
     */
    public function generateYear(GenerateYearBillsRequest $request, YearBillService $bills): JsonResponse
    {
        try {
            $result = $bills->generate(
                (int) $request->validated('year'),
                array_map('intval', $request->validated('fee_standard_ids'))
            );
        } catch (BillGenerationException $exception) {
            return ApiResponse::error($exception->getMessage());
        }

        return ApiResponse::success($result, '已生成全年账单');
    }

    /**
     * 查询某房屋尚未缴费的账单。
     */
    public function unpaid(House $house): JsonResponse
    {
        $bills = Bill::query()
            ->with('feeStandard:id,name,type')
            ->where('house_id', $house->id)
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
            'house_id' => $house->id,
            'count' => $bills->count(),
            'total_amount' => number_format((float) $total, 2, '.', ''),
            'list' => $bills,
        ]);
    }
}
