<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('insurance_company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('policy_id')->nullable()->constrained('policies')->nullOnDelete();
            $table->foreignId('insurance_request_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('subtotal', 14, 3)->default(0);
            $table->decimal('fees', 14, 3)->default(0);
            $table->decimal('tax', 14, 3)->default(0);
            $table->decimal('discount', 14, 3)->default(0);
            $table->decimal('amount', 14, 3);
            $table->string('currency', 3)->default('LYD');
            $table->string('status')->default('pending')->index(); // pending|paid|failed|cancelled|refunded|partial_refund
            $table->string('description')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('provider')->default('mock');
            $table->string('provider_transaction_id')->nullable();
            $table->decimal('amount', 14, 3);
            $table->string('currency', 3)->default('LYD');
            $table->string('status')->default('pending')->index(); // pending|processing|paid|failed|cancelled|refunded
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('mock');
            $table->string('event_id')->nullable();
            $table->json('payload')->nullable();
            $table->json('headers')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->string('status')->default('received');
            $table->string('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_logs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoices');
    }
};