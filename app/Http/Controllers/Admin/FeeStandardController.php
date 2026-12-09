<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BillGenerationException;
use App\Http\Requests\Admin\FeeStandardRequest;
use App\Http\Requests\Admin\GenerateMonthFeesRequest;
use App\Models\FeeStandard;
use App\Services\MonthBillService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeeStandardController extends AdminController
{
    /**
     * 收费标准列表。可按名称、类型、状态筛选。
     */
    public function index(Request $request): JsonResponse
    {
        $query = FeeStandard::query();

        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->input('keyword'));
            $query->where('name', 'like', '%'.$keyword.'%');
        }

        if ($request->filled('type')) {
            $query->where('type', (string) $request->input('type'));
        }

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $paginator = $query->orderByDesc('id')->paginate($this->perPage($request));

        return ApiResponse::success($this->pageData($paginator));
    }

    public function store(FeeStandardRequest $request): JsonResponse
    {
        $standard = FeeStandard::query()->create(
            FeeStandard::normalizeAmounts($request->validated())
        );

        return ApiResponse::success($standard, '创建成功', 201);
    }

    public function show(FeeStandard $feeStandard): JsonResponse
    {
        return ApiResponse::success($feeStandard);
    }

    public function update(FeeStandardRequest $request, FeeStandard $feeStandard, MonthBillService $bills): JsonResponse
    {
        DB::transaction(function () use ($request, $feeStandard, $bills): void {
            $feeStandard->update(FeeStandard::normalizeAmounts($request->validated()));
            $bills->syncUnpaid($feeStandard);
        });

        return ApiResponse::success($feeStandard->refresh(), '更新成功');
    }

    /**
     * 按月份生成房屋、车辆、门面房的全部待缴费订单。默认本月。
     */
    public function generate(GenerateMonthFeesRequest $request, MonthBillService $bills): JsonResponse
    {
        try {
            $result = $bills->generate($request->year(), $request->month());
        } catch (BillGenerationException $exception) {
            return ApiResponse::error($exception->getMessage());
        }

        return ApiResponse::success($result, '已生成待缴费订单');
    }

    public function destroy(FeeStandard $feeStandard): JsonResponse
    {
        $feeStandard->delete();

        return ApiResponse::success(null, '已删除');
    }
}
