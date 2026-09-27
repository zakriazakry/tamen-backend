<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AdminVehicleResource;
use App\Models\Vehicle;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    use FiltersRequests;

    public function index(Request $request)
    {
        $admin = $request->user('admin');

        $query = Vehicle::query()
            ->with(['owner', 'activePolicy'])
            ->withCount('policies');

        if (! $admin->isSystemAdmin()) {
            $companyIds = $admin->accessibleCompanyIds();
            $query->whereHas('policies', fn ($q) => $q->whereIn('insurance_company_id', $companyIds));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('plate_number', 'like', '%'.$search.'%')
                    ->orWhere('vin', 'like', '%'.$search.'%')
                    ->orWhere('make', 'like', '%'.$search.'%')
                    ->orWhere('model', 'like', '%'.$search.'%')
                    ->orWhere('registration_number', 'like', '%'.$search.'%')
                    ->orWhereHas('owner', fn ($o) => $o->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%'));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('company_id')) {
            $query->whereHas('policies', fn ($q) => $q->where('insurance_company_id', $request->company_id));
        }

        $query->orderByDesc('created_at');

        $vehicles = $query->paginate($this->perPage($request));

        return ApiResponse::success(
            AdminVehicleResource::collection($vehicles),
            null,
            ApiResponse::meta($vehicles->currentPage(), $vehicles->perPage(), $vehicles->lastPage(), $vehicles->total())
        );
    }

    public function show(Request $request, Vehicle $vehicle)
    {
        $admin = $request->user('admin');

        if (! $admin->isSystemAdmin()) {
            $companyIds = $admin->accessibleCompanyIds();
            $hasAccess = $vehicle->policies()->whereIn('insurance_company_id', $companyIds)->exists();

            if (! $hasAccess) {
                return ApiResponse::forbidden('لا تملك وصولاً لهذه المركبة');
            }
        }

        $vehicle->load(['owner', 'activePolicy', 'policies.company']);

        return ApiResponse::success(new AdminVehicleResource($vehicle));
    }
}