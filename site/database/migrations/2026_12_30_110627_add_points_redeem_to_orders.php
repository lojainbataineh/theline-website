<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «تبديل النقاط»: an order keeps the points it used, the discount they gave and the way and value it was placed under.
 * Fields are only added; existing orders keep 0 points and no discount.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('points_redeemed')->default(0)->after('reward_value');
            $table->decimal('points_discount', 10, 2)->default(0)->after('points_redeemed');
            $table->json('points_redeem')->nullable()->after('points_discount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['points_redeemed', 'points_discount', 'points_redeem']);
        });
    }
};
