<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Parameterized permission check for admin routes.
 * Usage: admin.permission:companies.view,companies.manage
 */
class AdminPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        /** @var \App\Models\AdminUser|null $admin */
        $admin = $request->user('admin');

        if (! $admin) {
            return ApiResponse::unauthorized();
        }

        $companyId = $request->route('company')
            ?? $request->route('insurance_company')
            ?? $request->input('insurance_company_id');

        if (is_object($companyId)) {
            $companyId = $companyId->getKey();
        }

        $companyId = $companyId !== null ? (int) $companyId : null;

        foreach ($permissions as $permission) {
            foreach (explode('|', $permission) as $single) {
                if ($admin->hasPermission($single, $companyId)) {
                    return $next($request);
                }
            }
        }

        return ApiResponse::forbidden('لا تملك صلاحية تنفيذ هذا الإجراء');
    }
}