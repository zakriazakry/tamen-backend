<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_companies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('legal_name')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('address')->nullable();
            $table->string('status')->default('active')->index(); // active|inactive|suspended
            $table->string('policy_prefix', 10)->nullable();
            $table->string('serial_prefix', 10)->nullable();
            $table->boolean('auto_issue_enabled')->default(false);
            $table->json('settings')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('insurance_company_branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 30)->nullable();
            $table->string('city');
            $table->string('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('insurance_company_admins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_company_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unique(['admin_user_id', 'insurance_company_id'], 'ica_unique');
        });

        Schema::table('admin_user_roles', function (Blueprint $table) {
            $table->foreign('insurance_company_id')->references('id')->on('insurance_companies')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('admin_user_roles', function (Blueprint $table) {
            $table->dropForeign(['insurance_company_id']);
        });
        Schema::dropIfExists('insurance_company_admins');
        Schema::dropIfExists('insurance_company_branches');
        Schema::dropIfExists('insurance_companies');
    }
};