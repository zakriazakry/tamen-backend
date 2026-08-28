<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\OfficerStoreRequest;
use App\Http\Resources\Api\V1\OfficerResource;
use App\Models\Officer;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OfficerController extends Controller
{
    use FiltersRequests;

    public function __construct(private NotificationService $notify) {}

    public function index(Request $request)
    {
        $query = Officer::query()->withCount('verifications');

        $this->applyFilters($query, $request, ['service_number', 'name', 'station', 'phone']);

        $officers = $query->paginate($this->perPage($request));

        return ApiResponse::success(
            $officers->items(),
            null,
            ApiResponse::meta($officers->currentPage(), $officers->perPage(), $officers->lastPage(), $officers->total())
        );
    }

    public function store(OfficerStoreRequest $request)
    {
        $officer = Officer::create($request->validated());

        $this->notify->audit('officer.created', $officer, null, $officer->toArray());

        return ApiResponse::created(new OfficerResource($officer), 'تم إنشاء الضابط بنجاح');
    }

    public function update(Request $request, Officer $officer)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'station' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'service_number' => ['sometimes', 'string', 'max:20', 'unique:officers,service_number,'.$officer->id],
            'password' => ['sometimes', 'string', 'min:8'],
        ]);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $before = $officer->toArray();
        $officer->update($validated);

        $this->notify->audit('officer.updated', $officer, $before, $officer->toArray());

        return ApiResponse::success(new OfficerResource($officer), 'تم تحديث الضابط');
    }

    public function updateStatus(Request $request, Officer $officer)
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $officer->update($validated);

        $this->notify->audit('officer.status_changed', $officer, null, $validated);

        return ApiResponse::success(new OfficerResource($officer), 'تم تحديث حالة الضابط');
    }
}