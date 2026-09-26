<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->text('review_note')->nullable()->after('description');
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->timestamp('paid_at')->nullable()->after('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table) {
            $table->dropColumn(['review_note', 'reviewed_at', 'paid_at']);
        });
    }
};
