<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menu categories. Ids are Baianati Platform's ids, kept so old links (/categories/{id}) still resolve.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->unsignedSmallInteger('sort')->nullable();
            $table->unsignedSmallInteger('home_sort')->nullable();
            $table->string('image')->nullable();
            $table->string('image_tab')->nullable();
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
