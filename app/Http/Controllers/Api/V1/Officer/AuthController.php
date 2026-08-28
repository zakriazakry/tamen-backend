<?php

namespace App\Http\Controllers\Api\V1\Officer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Officer\OfficerLoginRequest;
use App\Http\Resources\Api\V1\OfficerResource;
use App\Models\Officer;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(OfficerLoginRequest $request)
    {
        $officer = Officer::query()
            ->where('service_number', strtoupper(trim($request->service_number)))
            ->first();

        if (! $officer || ! Hash::check($request->password, $officer->password)) {
            return ApiResponse::error('الرقم الوظيفي أو كلمة المرور غير صحيحة، أو الحساب معطل', 'INVALID_CREDENTIALS', null, 401);
        }

        if (! $officer->is_active) {
            return ApiResponse::error('الرقم الوظيفي أو كلمة المرور غير صحيحة، أو الحساب معطل', 'INVALID_CREDENTIALS', null, 401);
        }

        $officer->update(['last_login_at' => now()]);

        $token = $officer->createToken('officer-token', ['officer'])->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'officer' => new OfficerResource($officer),
        ], 'تم تسجيل الدخول بنجاح');
    }

    public function logout(Request $request)
    {
        $request->user('officer')?->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'تم تسجيل الخروج');
    }

    public function me(Request $request)
    {
        return ApiResponse::success(new OfficerResource($request->user('officer')));
    }
}