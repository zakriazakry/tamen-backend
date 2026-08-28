<?php

namespace App\Http\Controllers\Api\V1\Officer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Officer\VerifyRequest;
use App\Services\VerificationService;
use App\Support\ApiResponse;

class VerifyController extends Controller
{
    public function __construct(private VerificationService $verification) {}

    public function verify(VerifyRequest $request)
    {
        $officerId = $request->user('officer')->id;

        $data = $this->verification->verifyForOfficer(
            $officerId,
            $request->serial,
            $request->method ?? 'serial',
        );

        return ApiResponse::success($data);
    }
}