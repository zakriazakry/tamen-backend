<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_company_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('description')->nullable();
            $table->string('category')->default('vehicle')->index(); // vehicle|third_party|comprehensive|other
            $table->string('status')->default('active')->index(); // active|inactive
            $table->boolean('requires_manual_review')->default(false);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->unique(['insurance_company_id', 'code']);
        });

        Schema::create('insurance_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_product_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->unsignedSmallInteger('duration_months')->default(12);
            $table->decimal('base_price', 14, 3)->default(0);
            $table->string('currency', 3)->default('LYD');
            $table->unsignedSmallInteger('min_vehicle_year')->nullable();
            $table->unsignedSmallInteger('max_vehicle_year')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('display_order')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['insurance_product_id', 'code']);
        });

        Schema::create('plan_pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_plan_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('rule_type'); // fixed_adjustment|percentage|multiplier
            $table->string('condition_key');
            $table->string('operator');
            $table->json('condition_value')->nullable();
            $table->decimal('adjustment_value', 14, 3);
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_document_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_product_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('label_ar');
            $table->string('label_en')->nullable();
            $table->json('file_types')->nullable();
            $table->unsignedInteger('max_size_mb')->default(5);
            $table->boolean('is_required')->default(true);
            $table->json('validation_rules')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_document_requirements');
        Schema::dropIfExists('plan_pricing_rules');
        Schema::dropIfExists('insurance_plans');
        Schema::dropIfExists('insurance_products');
    }
};