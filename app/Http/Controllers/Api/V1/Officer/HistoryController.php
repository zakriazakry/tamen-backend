<?php

namespace App\Http\Controllers\Api\V1\Officer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\VerificationHistoryResource;
use App\Models\VerificationHistory;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $history = VerificationHistory::query()
            ->where('officer_id', $request->user('officer')->id)
            ->orderByDesc('verified_at')
            ->paginate((int) $request->get('per_page', 20));

        return ApiResponse::success(
            VerificationHistoryResource::collection($history->items()),
            null,
            ApiResponse::meta(
                $history->currentPage(),
                $history->perPage(),
                $history->lastPage(),
                $history->total()
            )
        );
    }
}