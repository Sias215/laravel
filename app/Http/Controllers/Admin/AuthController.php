<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Role;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(private readonly JwtService $jwt) {}

    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:100'],
        ], [
            'username.required' => '请输入账号',
            'password.required' => '请输入密码',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $username = trim((string) $request->input('username'));
        $password = (string) $request->input('password');
        $admin = Admin::query()->where('username', $username)->first();

        if ($admin === null || ! Hash::check($password, $admin->password)) {
            return response()->json([
                'message' => '账号或密码错误',
            ], 401);
        }

        if (! $admin->isEnabled()) {
            return response()->json([
                'message' => '账号已停用',
            ], 403);
        }

        $admin->forceFill(['last_login_at' => now()])->save();
        $admin->load('assignment.role.permissions');
        $token = $this->jwt->issue($admin);

        return response()->json([
            'message' => '登录成功',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => $this->jwt->ttl(),
                'admin' => $this->profile($admin),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->user();

        return response()->json([
            'data' => $this->profile($admin),
        ]);
    }

    public function logout(): JsonResponse
    {
        return response()->json([
            'message' => '已退出登录',
        ]);
    }

    /**
     * @return array{id: int, name: string, username: string, is_super: bool, last_login_at: string|null, role: array{id: int, name: string}|null, permissions: list<string>}
     */
    private function profile(Admin $admin): array
    {
        $role = $admin->assignment?->role;

        return [
            'id' => $admin->id,
            'name' => $admin->name,
            'username' => $admin->username,
            'is_super' => $admin->isSuper(),
            'last_login_at' => $admin->last_login_at?->toDateTimeString(),
            'role' => $role instanceof Role ? [
                'id' => $role->id,
                'name' => $role->name,
            ] : null,
            'permissions' => $admin->permissionKeys(),
        ];
    }
}
