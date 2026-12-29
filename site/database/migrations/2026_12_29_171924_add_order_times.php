<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Order times (protocol Step 10, item 12). An order keeps the minutes worked out when it was placed (the slowest item,
 * the busy minutes, and for delivery the driving time and the handover), the driving minutes on their own, and the
 * time the customer is promised. The team sets that time when it accepts and moves it with −5 / +5 later; each of
 * those is a row in the order's history (from status = to status, with the minutes and the new promised time).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('estimate_minutes')->nullable()->after('prep_minutes');
            $table->unsignedSmallInteger('drive_minutes')->nullable()->after('estimate_minutes');
            $table->timestamp('promised_at')->nullable()->after('drive_minutes');
        });

        Schema::table('order_status_changes', function (Blueprint $table) {
            $table->smallInteger('minutes')->nullable()->after('reason');
            $table->timestamp('promised_at')->nullable()->after('minutes');
        });
    }

    public function down(): void
    {
        Schema::table('order_status_changes', function (Blueprint $table) {
            $table->dropColumn(['minutes', 'promised_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['estimate_minutes', 'drive_minutes', 'promised_at']);
        });
    }
};
