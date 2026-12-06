<?php

namespace App\Http\Controllers\Admin;

use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RoleController extends AdminController
{
    public function permissions(): JsonResponse
    {
        return response()->json([
            'data' => PermissionCatalog::grouped(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Role::query()->with('permissions')->withCount('assignments');

        if ($request->filled('keyword')) {
            $keyword = '%'.$this->escapeLike(trim((string) $request->input('keyword'))).'%';
            $query->where('name', 'like', $keyword);
        }

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $paginator = $query->orderByDesc('id')->paginate($this->perPage($request));
        $paginator->setCollection($paginator->getCollection()->map(fn (Role $role) => $this->payload($role)));

        return response()->json([
            'data' => $this->pageData($paginator),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->rules(), $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $role = DB::transaction(function () use ($validator) {
            $input = $validator->validated();
            $role = Role::query()->create([
                'name' => trim((string) $input['name']),
                'remark' => $this->nullableString($input['remark'] ?? null),
                'status' => array_key_exists('status', $input) ? (int) $input['status'] : 1,
            ]);
            $this->syncPermissions($role, $input['permissions'] ?? []);

            return $role;
        });
        $role->load('permissions')->loadCount('assignments');

        return response()->json([
            'message' => '角色已创建',
            'data' => $this->payload($role),
        ], 201);
    }

    public function show(Role $role): JsonResponse
    {
        $role->load('permissions')->loadCount('assignments');

        return response()->json([
            'data' => $this->payload($role),
        ]);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->rules($role), $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        DB::transaction(function () use ($role, $validator) {
            $input = $validator->validated();
            $role->update([
                'name' => trim((string) $input['name']),
                'remark' => $this->nullableString($input['remark'] ?? null),
                'status' => array_key_exists('status', $input) ? (int) $input['status'] : $role->status,
            ]);
            $this->syncPermissions($role, $input['permissions'] ?? []);
        });
        $role->load('permissions')->loadCount('assignments');

        return response()->json([
            'message' => '角色已更新',
            'data' => $this->payload($role),
        ]);
    }

    public function destroy(Role $role): JsonResponse
    {
        if ($role->assignments()->exists()) {
            return $this->invalid('该角色下还有账户，不能删除');
        }

        $role->delete();

        return response()->json([
            'message' => '角色已删除',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?Role $role = null): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('roles', 'name')->ignore($role?->id),
            ],
            'remark' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'integer', Rule::in([0, 1])],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in(PermissionCatalog::keys())],
        ];
    }

    /**
     * @param  list<string>  $permissions
     */
    private function syncPermissions(Role $role, array $permissions): void
    {
        $role->permissions()->delete();
        $rows = [];
        foreach (array_values(array_unique($permissions)) as $permission) {
            $rows[] = ['permission' => $permission];
        }
        if ($rows !== []) {
            $role->permissions()->createMany($rows);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'remark' => $role->remark,
            'status' => (int) $role->status,
            'account_count' => (int) ($role->assignments_count ?? $role->assignments()->count()),
            'permissions' => $role->permissions->pluck('permission')->values()->all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required' => '请输入角色名称',
            'name.unique' => '角色名称已存在',
            'name.max' => '角色名称不能超过 50 个字符',
            'remark.max' => '备注不能超过 255 个字符',
            'status.in' => '状态只能是 1 或 0',
            'permissions.present' => '请设置角色权限',
            'permissions.array' => '权限格式不正确',
            'permissions.*.in' => '包含无法分配的权限',
            'permissions.*.distinct' => '权限不能重复',
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function invalid(string $message): JsonResponse
    {
        return response()->json([
            'message' => $message,
        ], 422);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
