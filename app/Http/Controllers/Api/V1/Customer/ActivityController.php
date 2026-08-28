<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ActivityResource;
use App\Models\ActivityHistory;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $activity = ActivityHistory::query()
            ->where('user_id', $request->user('customer')->id)
            ->orderByDesc('created_at')
            ->paginate((int) $request->get('per_page', 20));

        return ApiResponse::success(
            ActivityResource::collection($activity->items()),
            null,
            ApiResponse::meta(
                $activity->currentPage(),
                $activity->perPage(),
                $activity->lastPage(),
                $activity->total()
            )
        );
    }
}