<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Offers (FEATURE-REVIEW item 11): a sale price may have a start and an end (empty = always), and an order line
 * keeps the unit price before the offer beside the price paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dateTime('sale_starts_at')->nullable()->after('sale_price');
            $table->dateTime('sale_ends_at')->nullable()->after('sale_starts_at');
        });

        Schema::table('order_lines', function (Blueprint $table) {
            $table->decimal('list_price', 8, 2)->nullable()->after('unit_price');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['sale_starts_at', 'sale_ends_at']));
        Schema::table('order_lines', fn (Blueprint $table) => $table->dropColumn('list_price'));
    }
};
