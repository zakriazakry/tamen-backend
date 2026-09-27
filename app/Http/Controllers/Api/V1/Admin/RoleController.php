<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        /** @var \App\Models\AdminUser $admin */
        $admin = $request->user('admin');

        // Company staff may only ever assign company-scoped roles, so the
        // catalogue they can read is narrowed to match.
        $query = Role::query()->with('permissions');

        if (! $admin->isSystemAdmin()) {
            $query->where('scope', Role::SCOPE_COMPANY);
        }

        $roles = $query->orderBy('name')->get()->map(fn (Role $role) => [
            'id' => $role->id,
            'name' => $role->name,
            'label_ar' => $role->label_ar,
            'scope' => $role->scope,
            'permissions' => $role->permissions->pluck('name')->values(),
        ]);

        return ApiResponse::success($roles);
    }
}
