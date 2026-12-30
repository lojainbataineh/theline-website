<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An optional free-text allergy note per product, in Arabic and English like the product's other texts (e.g. "قد
 * يحتوي على آثار مكسرات"). Empty for every product; the item sheet shows it only when filled in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('allergy_note_ar', 300)->nullable()->after('allergens');
            $table->string('allergy_note_en', 300)->nullable()->after('allergy_note_ar');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['allergy_note_ar', 'allergy_note_en']);
        });
    }
};
