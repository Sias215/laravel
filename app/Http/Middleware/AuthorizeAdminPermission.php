<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Support\PermissionCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeAdminPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Admin|null $admin */
        $admin = $request->user();
        $requirement = PermissionCatalog::requirement($request);

        if ($admin === null) {
            return $this->forbidden('请先登录');
        }

        if ($requirement === null || $admin->isSuper()) {
            return $next($request);
        }

        if ($requirement === 'super') {
            return $this->forbidden('仅超级管理员可操作');
        }

        foreach ((array) $requirement as $key) {
            if ($admin->hasPermission((string) $key)) {
                return $next($request);
            }
        }

        return $this->forbidden('没有操作权限');
    }

    private function forbidden(string $message): Response
    {
        return response()->json([
            'message' => $message,
        ], 403);
    }
}
