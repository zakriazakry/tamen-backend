<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->string('policy_number')->unique();
            $table->string('serial_number', 30)->unique();
            $table->foreignId('insurance_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('status')->default('pending')->index(); // pending|active|revoked|cancelled
            $table->timestamp('starts_at');
            $table->timestamp('expires_at');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->string('revoke_reason')->nullable();
            $table->decimal('price', 14, 3);
            $table->string('currency', 3)->default('LYD');
            $table->foreignId('invoice_id')->nullable();
            $table->json('policy_data_snapshot')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'status']);
            $table->index(['vehicle_id', 'status']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policies');
    }
};