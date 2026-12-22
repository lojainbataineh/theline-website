<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Products. Ids and slugs are Baianati Platform's, kept so old links (/product/{slug}) and
     * data/scenes.json product ids still resolve. category_id is the menu section the item shows in;
     * null for an item that is orderable by its link but on no menu section (#1 Latte, BRIEF 7.1).
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->nullable();
            $table->string('slug')->unique();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name_ar');
            $table->string('name_en');
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->decimal('price', 8, 2);
            $table->decimal('sale_price', 8, 2)->nullable();
            $table->decimal('cost_price', 8, 2)->nullable();
            $table->unsignedSmallInteger('prep_time_min')->nullable();
            $table->string('image')->nullable();
            $table->boolean('available')->default(true);
            $table->boolean('listed_on_menu')->default(true);
            $table->unsignedInteger('stock_qty')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['category_id', 'listed_on_menu', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
