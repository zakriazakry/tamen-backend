<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_quotes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('insurance_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_plan_id')->constrained()->cascadeOnDelete();
            $table->decimal('base_amount', 14, 3);
            $table->decimal('adjustments_amount', 14, 3)->default(0);
            $table->decimal('fees_amount', 14, 3)->default(0);
            $table->decimal('tax_amount', 14, 3)->default(0);
            $table->decimal('total_amount', 14, 3);
            $table->string('currency', 3)->default('LYD');
            $table->json('pricing_snapshot')->nullable();
            $table->timestamp('expires_at');
            $table->string('status')->default('active')->index(); // active|expired|converted|cancelled
            $table->timestamps();
        });

        Schema::create('insurance_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('insurance_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained('insurance_quotes')->nullOnDelete();
            $table->string('status')->default('draft')->index(); // draft|pending_documents|pending_review|approved|rejected|pending_payment|paid|issued|cancelled
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('insurance_request_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requirement_id')->nullable()->constrained('product_document_requirements')->nullOnDelete();
            $table->string('key');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('status')->default('pending'); // pending|approved|rejected
            $table->string('rejection_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_request_documents');
        Schema::dropIfExists('insurance_requests');
        Schema::dropIfExists('insurance_quotes');
    }
};