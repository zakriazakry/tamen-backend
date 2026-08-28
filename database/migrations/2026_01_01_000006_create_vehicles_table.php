<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('make');
            $table->string('model');
            $table->unsignedSmallInteger('year');
            $table->string('color');
            $table->string('plate_number', 20);
            $table->string('vin', 30)->nullable();
            $table->string('registration_number')->nullable();
            $table->string('vehicle_type')->default('sedan');
            $table->string('image_path')->nullable();
            $table->foreignId('active_policy_id')->nullable();
            $table->string('status')->default('active')->index(); // active|archived
            $table->timestamps();
            $table->softDeletes();

            $table->index('owner_id');
            $table->index('plate_number');
            $table->index('vin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};