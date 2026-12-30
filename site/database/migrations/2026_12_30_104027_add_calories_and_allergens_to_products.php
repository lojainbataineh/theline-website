<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calories and allergens (protocol Step 10, item 33): both optional; the item sheet shows each only when filled in.
 * Allergens are keys from a fixed list (App\Shop\Allergens).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedSmallInteger('calories')->nullable()->after('prep_time_min');
            $table->json('allergens')->nullable()->after('calories');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['calories', 'allergens']);
        });
    }
};
