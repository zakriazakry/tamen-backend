<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminLoginRequest;
use App\Http\Resources\Api\V1\StaffResource;
use App\Models\AdminUser;
use App\Models\Permission;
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

        $systemPermissions = Permission::scopeSystem();
        $companyPermissions = Permission::scopeCompany();

        // The super admin holds every permission, including ones added later.
        $effective = $admin->isSuperAdmin()
            ? array_merge($systemPermissions, $companyPermissions)
            : array_keys($admin->permissionMap());

        return ApiResponse::success([
            'user' => new StaffResource($admin),
            'scope' => $admin->scope(),
            'is_system_admin' => $admin->isSystemAdmin(),
            'is_super_admin' => $admin->isSuperAdmin(),
            // '*' keeps the wildcard contract for existing clients.
            'permissions' => $admin->isSuperAdmin() ? ['*'] : $effective,
            'system_permissions' => array_values(array_intersect($effective, $systemPermissions)),
            'company_permissions' => array_values(array_intersect($effective, $companyPermissions)),
            'accessible_company_ids' => $admin->accessibleCompanyIds(),
        ]);
    }
}