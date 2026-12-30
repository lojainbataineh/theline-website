<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who changed the loyalty settings, where and when, with each value before and after. Shown in the loyalty section's
 * log beside the manual point changes. Rows are never edited or deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_setting_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 10);
            $table->json('changes');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_setting_changes');
    }
};
