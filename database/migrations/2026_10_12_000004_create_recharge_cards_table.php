<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recharge_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('recharge_card_batches')->cascadeOnDelete();
            // Keyed hash of the 10-digit code — the code itself is never stored.
            $table->string('code_hash', 64)->unique();
            $table->decimal('amount', 18, 3);
            $table->string('status', 10)->default('unused'); // unused | used | disabled
            $table->foreignId('used_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['batch_id', 'status']);
            $table->index('used_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recharge_cards');
    }
};
