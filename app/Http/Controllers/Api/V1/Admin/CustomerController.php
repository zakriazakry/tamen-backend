<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Http\Resources\Api\V1\VehicleResource;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    use FiltersRequests;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        $query = User::query()->withCount(['vehicles', 'policies']);

        // Company staff only ever see customers holding a policy with one of
        // their own companies.
        if ($companyIds !== null) {
            $query->whereHas('policies', fn ($q) => $q->whereIn('insurance_company_id', $companyIds));
        }

        $this->applyFilters($query, $request, ['name', 'phone', 'email', 'national_id']);

        $users = $query->paginate($this->perPage($request));

        return ApiResponse::success(
            $users->items(),
            null,
            ApiResponse::meta($users->currentPage(), $users->perPage(), $users->lastPage(), $users->total())
        );
    }

    public function show(Request $request, User $user)
    {
        $admin = $request->user('admin');
        $companyIds = $admin->isSystemAdmin() ? null : $admin->accessibleCompanyIds();

        if ($companyIds !== null) {
            $hasAccess = $user->policies()->whereIn('insurance_company_id', $companyIds)->exists();

            if (! $hasAccess) {
                return ApiResponse::forbidden('لا تملك وصولاً لهذا العميل');
            }
        }

        $user->load(['vehicles', 'policies', 'invoices']);

        return ApiResponse::success([
            'user' => new UserResource($user),
            'vehicles' => VehicleResource::collection($user->vehicles),
            'vehicles_count' => $user->vehicles->count(),
            'policies_count' => $user->policies->count(),
            'invoices_total' => (float) $user->invoices->where('status', 'paid')->sum('amount'),
        ]);
    }

    public function updateStatus(Request $request, User $user)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,blocked,pending'],
        ]);

        $before = ['status' => $user->status];
        $user->update($validated);

        $this->notify->audit('customer.status_changed', $user, $before, $validated);

        return ApiResponse::success(new UserResource($user), 'تم تحديث حالة العميل');
    }
}