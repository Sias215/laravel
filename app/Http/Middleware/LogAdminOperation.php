<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\OperationLog;
use App\Support\PermissionCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LogAdminOperation
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldLog($request, $response)) {
            return $response;
        }

        try {
            $this->write($request, $response);
        } catch (Throwable) {
            // 日志失败不影响已经完成的业务操作。
        }

        return $response;
    }

    private function shouldLog(Request $request, Response $response): bool
    {
        if (! in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return false;
        }

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            return false;
        }

        $path = trim($request->path(), '/');

        return ! preg_match('#(^|/)logout$#', $path);
    }

    private function write(Request $request, Response $response): void
    {
        /** @var Admin|null $admin */
        $admin = $request->user();
        if ($admin === null) {
            return;
        }

        $action = PermissionCatalog::actionOf($request);
        $module = PermissionCatalog::moduleOf($request);
        $message = $this->message($response);
        $summary = PermissionCatalog::label($module).'：'.($message !== '' ? $message : PermissionCatalog::actionLabel($action));

        OperationLog::query()->create([
            'admin_id' => $admin->id,
            'admin_name' => $admin->name,
            'username' => $admin->username,
            'action' => $action,
            'module' => $module,
            'summary' => mb_substr($summary, 0, 255),
            'method' => strtoupper($request->method()),
            'path' => '/'.trim($request->path(), '/'),
            'ip' => $request->ip(),
        ]);
    }

    private function message(Response $response): string
    {
        $payload = json_decode($response->getContent(), true);
        if (! is_array($payload)) {
            return '';
        }

        $message = $payload['message'] ?? '';

        return is_string($message) ? trim($message) : '';
    }
}
