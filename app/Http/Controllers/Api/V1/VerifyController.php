<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\VerificationService;
use App\Support\ApiResponse;

class VerifyController extends Controller
{
    public function __construct(private VerificationService $verification) {}

    public function show(string $serial)
    {
        return ApiResponse::success($this->verification->verifyPublic($serial));
    }
}