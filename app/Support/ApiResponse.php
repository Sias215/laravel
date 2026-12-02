<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * 后台接口统一返回 message + data。
 */
class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'ok', int $status = 200): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function error(string $message, int $status = 422, mixed $data = null): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
