<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOfficer
{
    public function handle(Request $request, Closure $next): Response
    {
        $officer = $request->user('officer');

        if (! $officer) {
            return ApiResponse::unauthorized('يجب تسجيل دخول الضابط أولاً');
        }

        if (! $officer->is_active) {
            return ApiResponse::forbidden('حساب الضابط معطل');
        }

        return $next($request);
    }
}