<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StaffStoreRequest;
use App\Http\Resources\Api\V1\StaffResource;
use App\Models\AdminUser;
use App\Models\InsuranceCompany;
use App\Models\Role;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    use FiltersRequests;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request, InsuranceCompany $company)
    {
        $query = AdminUser::query()
            ->with('roles')
            ->whereHas('roles', fn ($q) => $q->wherePivot('insurance_company_id', $company->id));

        $this->applyFilters($query, $request, ['name', 'email', 'phone']);

        $staff = $query->paginate($this->perPage($request));

        return ApiResponse::success(
            StaffResource::collection($staff->items()),
            null,
            ApiResponse::meta($staff->currentPage(), $staff->perPage(), $staff->lastPage(), $staff->total())
        );
    }

    public function store(StaffStoreRequest $request, InsuranceCompany $company)
    {
        $admin = AdminUser::create([
            'name' => $request->name,
            'email' => strtolower(trim($request->email)),
            'phone' => $request->phone,
            'password' => $request->password,
            'is_active' => true,
        ]);

        $roleIds = $request->role_ids ?? Role::query()->where('name', 'company_admin')->pluck('id');

        foreach ($roleIds as $roleId) {
            $admin->roles()->attach($roleId, ['insurance_company_id' => $company->id]);
        }

        $admin->load('roles');

        $this->notify->audit('staff.created', $admin, null, $admin->toArray(), $company->id);

        return ApiResponse::created(new StaffResource($admin), 'تم إنشاء الموظف بنجاح');
    }

    public function update(Request $request, AdminUser $staff)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['sometimes', 'email', 'unique:admin_users,email,'.$staff->id],
            'password' => ['sometimes', 'string', 'min:8'],
        ]);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $before = $staff->toArray();
        $staff->update($validated);

        $this->notify->audit('staff.updated', $staff, $before, $staff->toArray(), $request->user('admin')->isSuperAdmin() ? null : null);

        return ApiResponse::success(new StaffResource($staff->load('roles')), 'تم تحديث الموظف');
    }

    public function updateRoles(Request $request, AdminUser $staff)
    {
        $validated = $request->validate([
            'role_ids' => ['required', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'insurance_company_id' => ['nullable', 'integer', 'exists:insurance_companies,id'],
        ]);

        $companyId = $validated['insurance_company_id'] ?? $request->route('company')?->id ?? null;

        $staff->roles()->detach();

        foreach ($validated['role_ids'] as $roleId) {
            $staff->roles()->attach($roleId, ['insurance_company_id' => $companyId]);
        }

        $this->notify->audit('staff.roles_updated', $staff, null, ['role_ids' => $validated['role_ids']], $companyId);

        return ApiResponse::success(new StaffResource($staff->load('roles')), 'تم تحديث الأدوار');
    }

    public function updateStatus(Request $request, AdminUser $staff)
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $staff->update($validated);

        $this->notify->audit('staff.status_changed', $staff, null, $validated);

        return ApiResponse::success(new StaffResource($staff->load('roles')), 'تم تحديث الحالة');
    }
}