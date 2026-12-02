<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrearsExport;
use App\Http\Requests\Admin\ArrearsQueryRequest;
use App\Models\Bill;
use App\Services\ArrearsQuery;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ArrearsController extends AdminController
{
    /**
     * 欠费列表。可按年份、月份、楼栋、费用类型筛选，默认只返回未缴费账单。
     */
    public function index(ArrearsQueryRequest $request, ArrearsQuery $arrears): JsonResponse
    {
        $paginator = $arrears->builder($request->filters())->paginate($this->perPage($request));
        $paginator->setCollection(
            $paginator->getCollection()->map(fn (Bill $bill) => $arrears->present($bill))->values()
        );

        return ApiResponse::success($this->pageData($paginator));
    }

    /**
     * 按与列表相同的条件导出 Excel。
     */
    public function export(ArrearsQueryRequest $request): BinaryFileResponse
    {
        return Excel::download(new ArrearsExport($request->filters()), '欠费查询.xlsx');
    }
}
