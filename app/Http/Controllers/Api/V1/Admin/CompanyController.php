<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\CompanyStoreRequest;
use App\Http\Requests\Api\V1\Admin\CompanyUpdateRequest;
use App\Http\Resources\Api\V1\CompanyResource;
use App\Models\InsuranceCompany;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    use FiltersRequests;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request)
    {
        $admin = $request->user('admin');

        $query = InsuranceCompany::query()
            ->withCount(['branches', 'products', 'policies']);

        if (! $admin->isSystemAdmin()) {
            $query->whereIn('id', $admin->accessibleCompanyIds());
        }

        $this->applyFilters($query, $request, ['name_ar', 'name_en', 'code', 'legal_name']);

        $companies = $query->paginate($this->perPage($request));

        return ApiResponse::success(
            CompanyResource::collection($companies->items()),
            null,
            ApiResponse::meta($companies->currentPage(), $companies->perPage(), $companies->lastPage(), $companies->total())
        );
    }

    public function store(CompanyStoreRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('companies', 'public');
        }
        unset($data['logo']);

        $company = InsuranceCompany::create($data + ['created_by' => $request->user('admin')->id]);

        $this->notify->audit('company.created', $company, null, $company->toArray(), $company->id);

        return ApiResponse::created(new CompanyResource($company), 'تم إنشاء الشركة بنجاح');
    }

    public function show(Request $request, InsuranceCompany $company)
    {
        $admin = $request->user('admin');
        if (! $admin->isSystemAdmin() && ! $admin->canAccessCompany($company->id)) {
            return ApiResponse::forbidden('لا تملك وصولاً لهذه الشركة');
        }

        $company->loadCount(['branches', 'products', 'policies']);

        return ApiResponse::success(new CompanyResource($company));
    }

    public function update(CompanyUpdateRequest $request, InsuranceCompany $company)
    {
        $before = $company->toArray();
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('companies', 'public');
        }
        unset($data['logo']);

        $company->update($data);

        $this->notify->audit('company.updated', $company, $before, $company->toArray(), $company->id);

        return ApiResponse::success(new CompanyResource($company), 'تم تحديث الشركة بنجاح');
    }

    public function destroy(Request $request, InsuranceCompany $company)
    {
        $this->notify->audit('company.deleted', $company, $company->toArray(), null, $company->id);

        $company->delete();

        return ApiResponse::success(null, 'تم حذف الشركة');
    }

    public function updateStatus(Request $request, InsuranceCompany $company)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,inactive,suspended'],
        ]);

        $before = ['status' => $company->status];
        $company->update($validated);

        $this->notify->audit('company.status_changed', $company, $before, $validated, $company->id);

        return ApiResponse::success(new CompanyResource($company), 'تم تحديث الحالة');
    }

    public function uploadLogo(Request $request, InsuranceCompany $company)
    {
        $validated = $request->validate([
            'logo' => ['required', 'image', 'max:5120'],
        ]);

        $company->update(['logo_path' => $request->file('logo')->store('companies', 'public')]);

        return ApiResponse::success(new CompanyResource($company), 'تم رفع الشعار');
    }
}