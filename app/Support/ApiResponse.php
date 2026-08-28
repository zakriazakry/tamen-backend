<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Standard API envelope shared by every endpoint:
 *
 * Success:
 *   { success: true, message: null, data: {...}, meta: null }
 *
 * Error:
 *   { success: false, message: "...", code: "VALIDATION_ERROR", errors: { field: [...] } }
 */
class ApiResponse
{
    public static function success(
        mixed $data = null,
        ?string $message = null,
        mixed $meta = null,
        int $status = 200,
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ], $status);
    }

    public static function created(mixed $data = null, ?string $message = null, mixed $meta = null): JsonResponse
    {
        return static::success($data, $message, $meta, 201);
    }

    public static function error(
        string $message,
        ?string $code = null,
        mixed $errors = null,
        int $status = 400,
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => $errors,
        ], $status);
    }

    public static function validation(mixed $errors, ?string $message = null): JsonResponse
    {
        return static::error($message ?? 'بيانات غير صحيحة', 'VALIDATION_ERROR', $errors, 422);
    }

    public static function notFound(?string $message = null): JsonResponse
    {
        return static::error($message ?? 'المورد غير موجود', 'NOT_FOUND', null, 404);
    }

    public static function forbidden(?string $message = null): JsonResponse
    {
        return static::error($message ?? 'لا تملك صلاحية تنفيذ هذا الإجراء', 'FORBIDDEN', null, 403);
    }

    public static function unauthorized(?string $message = null): JsonResponse
    {
        return static::error($message ?? 'غير مصرح لك بالدخول', 'UNAUTHORIZED', null, 401);
    }

    public static function meta(int $currentPage, int $perPage, int $lastPage, int $total): array
    {
        return [
            'current_page' => $currentPage,
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'total' => $total,
        ];
    }
}