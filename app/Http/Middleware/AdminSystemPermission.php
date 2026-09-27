<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform-only permission check. Blocks company staff outright, so a company
 * role can never be escalated into a system capability.
 *
 * Usage: admin.system:system.settings.manage
 */
class AdminSystemPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        /** @var \App\Models\AdminUser|null $admin */
        $admin = $request->user('admin');

        if (! $admin) {
            return ApiResponse::unauthorized();
        }

        if (! $admin->isSystemAdmin()) {
            return ApiResponse::forbidden('هذا الإجراء متاح لفريق النظام فقط');
        }

        foreach ($permissions as $permission) {
            foreach (explode('|', $permission) as $single) {
                if ($admin->hasSystemPermission($single)) {
                    return $next($request);
                }
            }
        }

        return ApiResponse::forbidden('لا تملك صلاحية تنفيذ هذا الإجراء');
    }
}
