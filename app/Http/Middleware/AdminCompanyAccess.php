<?php

namespace App\Http\Middleware;

use App\Models\InsuranceCompany;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ensures the admin (non-super-admin) can only access companies they are
 * assigned to. Server-side proof — never trust company_id from the client.
 */
class AdminCompanyAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \App\Models\AdminUser|null $admin */
        $admin = $request->user('admin');

        if (! $admin) {
            return ApiResponse::unauthorized();
        }

        if ($admin->isSuperAdmin()) {
            return $next($request);
        }

        $companyId = $request->route('company')
            ?? $request->route('insurance_company')
            ?? $request->input('insurance_company_id');

        if (is_object($companyId)) {
            $companyId = $companyId->getKey();
        }

        if ($companyId === null) {
            return ApiResponse::forbidden('هذا المورد يتطلب شركة محددة');
        }

        $company = InsuranceCompany::find($companyId);
        if (! $company || ! $admin->canAccessCompany((int) $companyId)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        return $next($request);
    }
}