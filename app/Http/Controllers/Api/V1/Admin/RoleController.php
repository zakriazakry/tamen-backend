<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Support\ApiResponse;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::query()
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'label_ar' => $role->label_ar,
                'permissions' => $role->permissions->pluck('name'),
            ]);

        return ApiResponse::success($roles);
    }
}