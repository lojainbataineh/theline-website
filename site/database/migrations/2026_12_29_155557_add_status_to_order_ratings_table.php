<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ratings are approved before the site shows them: pending (new), approved (on «نبذة عنا») or hidden. Who changed it
 * and when are kept. Ratings saved before this are pending, so nothing appears on the site without the shop's yes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_ratings', function (Blueprint $table) {
            $table->string('status', 12)->default('pending')->after('comment')->index();
            $table->timestamp('status_at')->nullable()->after('status');
            $table->foreignId('status_by')->nullable()->after('status_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_ratings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('status_by');
            $table->dropColumn(['status', 'status_at']);
        });
    }
};
