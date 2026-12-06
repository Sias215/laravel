<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Services\JwtService;
use Closure;
use Firebase\JWT\ExpiredException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthenticateAdminJwt
{
    public function __construct(private readonly JwtService $jwt) {}

    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Authorization', '');

        if (! preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            return $this->unauthorized('请先登录');
        }

        try {
            $payload = $this->jwt->decode($matches[1]);
        } catch (ExpiredException) {
            return $this->unauthorized('登录已过期，请重新登录');
        } catch (Throwable) {
            return $this->unauthorized('登录凭证无效，请重新登录');
        }

        $adminId = isset($payload->sub) ? (int) $payload->sub : 0;
        $admin = $adminId > 0 ? Admin::query()->find($adminId) : null;

        if ($admin === null || ! $admin->isEnabled()) {
            return $this->unauthorized('登录已失效，请重新登录');
        }

        $admin->load('assignment.role.permissions');
        $request->attributes->set('admin', $admin);
        $request->setUserResolver(static fn () => $admin);

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json([
            'message' => $message,
        ], 401);
    }
}
