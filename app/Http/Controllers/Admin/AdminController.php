<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

abstract class AdminController extends Controller
{
    protected function perPage(Request $request): int
    {
        return min(100, max(1, $request->integer('per_page', 15)));
    }

    /**
     * @return array{list: array<int, mixed>, pagination: array{current_page: int, per_page: int, total: int, last_page: int}}
     */
    protected function pageData(LengthAwarePaginator $paginator): array
    {
        return [
            'list' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }
}
