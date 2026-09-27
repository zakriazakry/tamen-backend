<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AuditLogResource;
use App\Models\AuditLog;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use FiltersRequests;

    public function index(Request $request)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        $query = AuditLog::query();

        if ($companyIds !== null) {
            $query->whereIn('insurance_company_id', $companyIds);
        }

        $this->applyFilters($query, $request, ['action', 'actor_type']);

        $logs = $query->orderByDesc('created_at')->paginate($this->perPage($request));

        return ApiResponse::success(
            AuditLogResource::collection($logs->items()),
            null,
            ApiResponse::meta($logs->currentPage(), $logs->perPage(), $logs->lastPage(), $logs->total())
        );
    }
}