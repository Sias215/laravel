<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Models\AdminRole;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AccountController extends AdminController
{
    public function index(Request $request): JsonResponse
    {
        $query = Admin::query()->with('assignment.role');

        if ($request->filled('keyword')) {
            $keyword = '%'.$this->escapeLike(trim((string) $request->input('keyword'))).'%';
            $query->where(function ($builder) use ($keyword) {
                $builder->where('name', 'like', $keyword)->orWhere('username', 'like', $keyword);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $paginator = $query->orderByDesc('id')->paginate($this->perPage($request));
        $paginator->setCollection($paginator->getCollection()->map(fn (Admin $admin) => $this->payload($admin)));

        return response()->json([
            'data' => $this->pageData($paginator),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:50', 'unique:admins,username'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'status' => ['sometimes', 'integer', Rule::in([0, 1])],
        ], $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $input = $validator->validated();
        $username = trim((string) $input['username']);
        if ($username === 'admin') {
            return $this->invalid('不能使用超级管理员账号');
        }

        $role = Role::query()->findOrFail((int) $input['role_id']);
        $admin = Admin::query()->create([
            'name' => trim((string) $input['name']),
            'username' => $username,
            'password' => (string) $input['password'],
            'status' => array_key_exists('status', $input) ? (int) $input['status'] : 1,
        ]);
        AdminRole::query()->create([
            'admin_id' => $admin->id,
            'role_id' => $role->id,
        ]);
        $admin->load('assignment.role');

        return response()->json([
            'message' => '账户已创建',
            'data' => $this->payload($admin),
        ], 201);
    }

    public function show(Admin $account): JsonResponse
    {
        $account->load('assignment.role');

        return response()->json([
            'data' => $this->payload($account),
        ]);
    }

    public function update(Request $request, Admin $account): JsonResponse
    {
        if ($account->isSuper()) {
            return $this->invalid('不能修改超级管理员的角色或状态');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:50'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'status' => ['sometimes', 'integer', Rule::in([0, 1])],
        ], $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $input = $validator->validated();
        $account->update([
            'name' => trim((string) $input['name']),
            'status' => array_key_exists('status', $input) ? (int) $input['status'] : $account->status,
        ]);
        AdminRole::query()->updateOrCreate(
            ['admin_id' => $account->id],
            ['role_id' => (int) $input['role_id']],
        );
        $account->load('assignment.role');

        return response()->json([
            'message' => '账户已更新',
            'data' => $this->payload($account),
        ]);
    }

    public function password(Request $request, Admin $account): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], $this->messages());

        if ($validator->fails()) {
            return $this->invalid($validator->errors()->first());
        }

        $account->password = (string) $validator->validated()['password'];
        $account->save();

        return response()->json([
            'message' => '密码已重置',
        ]);
    }

    public function destroy(Request $request, Admin $account): JsonResponse
    {
        if ($account->isSuper() || $account->id === $request->user()?->id) {
            return $this->invalid('不能删除该账户');
        }

        $account->assignment()->delete();
        $account->delete();

        return response()->json([
            'message' => '账户已删除',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Admin $admin): array
    {
        $role = $admin->assignment?->role;

        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'username' => $admin->username,
            'status' => (int) $admin->status,
            'is_super' => $admin->isSuper(),
            'last_login_at' => $admin->last_login_at?->toDateTimeString(),
            'role' => $role instanceof Role ? [
                'id' => $role->id,
                'name' => $role->name,
                'status' => (int) $role->status,
            ] : null,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'name.required' => '请输入姓名',
            'name.max' => '姓名不能超过 50 个字符',
            'username.required' => '请输入账号',
            'username.unique' => '账号已存在',
            'username.max' => '账号不能超过 50 个字符',
            'password.required' => '请输入密码',
            'password.min' => '密码至少 6 位',
            'password.max' => '密码不能超过 100 个字符',
            'role_id.required' => '请选择角色',
            'role_id.exists' => '角色不存在',
            'status.in' => '状态只能是 1 或 0',
        ];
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
