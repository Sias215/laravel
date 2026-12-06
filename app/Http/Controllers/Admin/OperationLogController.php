<?php

namespace App\Http\Controllers\Admin;

use App\Models\OperationLog;
use App\Support\PermissionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OperationLogController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'module' => ['nullable', 'string', Rule::in(array_keys(PermissionCatalog::MODULES + PermissionCatalog::EXTRA_LABELS))],
            'action' => ['nullable', 'string', Rule::in(array_keys(PermissionCatalog::ACTION_LABELS))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ], [
            'module.in' => '模块不存在',
            'action.in' => '操作类型不正确',
            'date_from.date' => '开始日期不正确',
            'date_to.date' => '结束日期不正确',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $query = OperationLog::query();

        if ($request->filled('keyword')) {
            $keyword = '%'.$this->escapeLike(trim((string) $request->input('keyword'))).'%';
            $query->where(function ($builder) use ($keyword) {
                $builder->where('admin_name', 'like', $keyword)
                    ->orWhere('username', 'like', $keyword)
                    ->orWhere('summary', 'like', $keyword);
            });
        }

        if ($request->filled('module')) {
            $query->where('module', (string) $request->input('module'));
        }

        if ($request->filled('action')) {
            $query->where('action', (string) $request->input('action'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', (string) $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', (string) $request->input('date_to'));
        }

        $paginator = $query->orderByDesc('id')->paginate($this->perPage($request));
        $paginator->setCollection($paginator->getCollection()->map(function (OperationLog $log) {
            return [
                'id' => $log->id,
                'admin_id' => $log->admin_id,
                'admin_name' => $log->admin_name,
                'username' => $log->username,
                'action' => $log->action,
                'action_label' => PermissionCatalog::actionLabel($log->action),
                'module' => $log->module,
                'module_label' => PermissionCatalog::label($log->module),
                'summary' => $log->summary,
                'method' => $log->method,
                'path' => $log->path,
                'ip' => $log->ip,
                'created_at' => $log->created_at?->toDateTimeString(),
            ];
        }));

        return response()->json([
            'data' => $this->pageData($paginator),
        ]);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
