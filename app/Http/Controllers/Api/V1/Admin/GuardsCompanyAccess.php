<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

trait GuardsCompanyAccess
{
    /**
     * Verifies the record belongs to a company the admin can reach.
     *
     * Required on every route whose company is only implied by the record
     * itself (branches/{branch}, products/{product}, ...), because the
     * permission middleware has no `{company}` segment to scope against.
     */
    protected function ensureCompanyAccess(Request $request, ?int $companyId): ?Response
    {
        $admin = $request->user('admin');

        if (! $admin) {
            return ApiResponse::unauthorized();
        }

        if ($companyId === null || ! $admin->canAccessCompany($companyId)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        return null;
    }
}
