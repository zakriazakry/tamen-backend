<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\VehicleStoreRequest;
use App\Http\Resources\Api\V1\VehicleResource;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $vehicles = Vehicle::query()
            ->where('owner_id', $request->user('customer')->id)
            ->orderByDesc('created_at')
            ->get();

        return ApiResponse::success(VehicleResource::collection($vehicles));
    }

    public function store(VehicleStoreRequest $request)
    {
        /** @var User $user */
        $user = $request->user('customer');

        $vehicle = Vehicle::create($request->validated() + [
            'owner_id' => $user->id,
        ]);

        app(NotificationService::class)->vehicleAdded($user, $vehicle);

        return ApiResponse::created(new VehicleResource($vehicle), 'تمت إضافة المركبة بنجاح');
    }

    public function show(Request $request, Vehicle $vehicle)
    {
        if ($vehicle->owner_id !== $request->user('customer')->id) {
            return ApiResponse::error('المركبة غير موجودة', 'NOT_FOUND', null, 404);
        }

        return ApiResponse::success(new VehicleResource($vehicle));
    }
}