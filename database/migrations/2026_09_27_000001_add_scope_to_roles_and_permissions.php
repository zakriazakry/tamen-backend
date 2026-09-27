<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('scope', 20)->default(Role::SCOPE_COMPANY)->after('label_ar')->index();
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->string('scope', 20)->default(Permission::SCOPE_COMPANY)->after('label_ar')->index();
        });

        // The legacy flat names (companies.view, reports.view, ...) are replaced by the
        // scoped matrix. role_permissions cascades on delete, so this cleans the links.
        DB::table('permissions')->whereNotIn('name', array_keys(Permission::CATALOG))->delete();
        DB::table('roles')->whereNotIn('name', array_keys(Role::CATALOG))->delete();
    }

    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn('scope');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('scope');
        });
    }
};
