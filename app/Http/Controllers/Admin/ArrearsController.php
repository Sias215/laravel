<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrearsExport;
use App\Http\Requests\Admin\ArrearsQueryRequest;
use App\Services\ArrearsQuery;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ArrearsController extends AdminController
{
    /**
     * 欠费列表。默认只返回有效期早于今天或还没有有效期的对象。
     */
    public function index(ArrearsQueryRequest $request, ArrearsQuery $arrears): JsonResponse
    {
        return ApiResponse::success($this->pageData($arrears->paginate($request->filters(), $this->perPage($request))));
    }

    /**
     * 按与列表相同的条件导出 Excel。
     */
    public function export(ArrearsQueryRequest $request): BinaryFileResponse
    {
        return Excel::download(new ArrearsExport($request->filters()), '欠费查询.xlsx');
    }
}
