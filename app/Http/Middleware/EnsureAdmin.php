<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->user('admin');

        if (! $admin) {
            return ApiResponse::unauthorized('يجب تسجيل دخول المشرف أولاً');
        }

        if (! $admin->is_active) {
            return ApiResponse::forbidden('حساب المشرف معطل');
        }

        return $next($request);
    }
}