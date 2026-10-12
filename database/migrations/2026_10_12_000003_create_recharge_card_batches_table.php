<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recharge_card_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_number')->unique();
            $table->decimal('amount', 18, 3);
            $table->unsignedInteger('quantity');
            $table->foreignId('created_by')->nullable()->constrained('admin_users')->nullOnDelete();
            // Encrypted archive of the plaintext codes, used only for exports.
            $table->string('codes_file_path')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recharge_card_batches');
    }
};
