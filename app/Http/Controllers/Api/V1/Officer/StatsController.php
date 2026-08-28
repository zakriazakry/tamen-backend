<?php

namespace App\Http\Controllers\Api\V1\Officer;

use App\Http\Controllers\Controller;
use App\Models\VerificationHistory;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function index(Request $request)
    {
        $officerId = $request->user('officer')->id;

        $total = VerificationHistory::query()
            ->where('officer_id', $officerId)
            ->count();

        $today = VerificationHistory::query()
            ->where('officer_id', $officerId)
            ->whereDate('verified_at', today())
            ->count();

        return ApiResponse::success([
            'total_verifications' => $total,
            'today_verifications' => $today,
        ]);
    }
}