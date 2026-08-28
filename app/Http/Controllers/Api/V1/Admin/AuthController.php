<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminLoginRequest;
use App\Http\Resources\Api\V1\StaffResource;
use App\Models\AdminUser;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(AdminLoginRequest $request)
    {
        $admin = AdminUser::query()
            ->with('roles')
            ->where('email', strtolower(trim($request->email)))
            ->first();

        if (! $admin || ! Hash::check($request->password, $admin->password)) {
            return ApiResponse::error('البريد الإلكتروني أو كلمة المرور غير صحيحة', 'INVALID_CREDENTIALS', null, 401);
        }

        if (! $admin->is_active) {
            return ApiResponse::error('الحساب معطل', 'ACCOUNT_DISABLED', null, 403);
        }

        $admin->update(['last_login_at' => now()]);

        $token = $admin->createToken('admin-token', ['admin'])->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => new StaffResource($admin),
        ], 'تم تسجيل الدخول بنجاح');
    }

    public function logout(Request $request)
    {
        $request->user('admin')?->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'تم تسجيل الخروج');
    }

    public function me(Request $request)
    {
        /** @var AdminUser $admin */
        $admin = $request->user('admin');
        $admin->load('roles');

        return ApiResponse::success([
            'user' => new StaffResource($admin),
            'permissions' => $admin->isSuperAdmin()
                ? ['*']
                : $admin->roles()->with('permissions')->get()
                    ->pluck('permissions')
                    ->flatten()
                    ->pluck('name')
                    ->unique()
                    ->values(),
            'accessible_company_ids' => $admin->accessibleCompanyIds(),
            'is_super_admin' => $admin->isSuperAdmin(),
        ]);
    }
}