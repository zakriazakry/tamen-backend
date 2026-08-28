<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('customer');

        if (! $user) {
            return ApiResponse::unauthorized('يجب تسجيل الدخول أولاً');
        }

        if ($user->status !== 'active') {
            return ApiResponse::forbidden('حسابك غير نشط');
        }

        return $next($request);
    }
}