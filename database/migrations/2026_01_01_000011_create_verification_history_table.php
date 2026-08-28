<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('officer_id')->constrained('officers')->cascadeOnDelete();
            $table->foreignId('policy_id')->nullable()->constrained('policies')->nullOnDelete();
            $table->string('serial_number');
            $table->string('vehicle_plate')->nullable();
            $table->string('policy_status')->default('not_found');
            $table->string('verification_method')->default('serial'); // serial|qr
            $table->timestamp('verified_at');
            $table->string('device_id')->nullable();
            $table->json('metadata')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_history');
    }
};