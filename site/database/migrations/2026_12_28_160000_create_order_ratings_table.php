<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Rate your order" (FEATURE-REVIEW item 4; the platform had order ratings ON): one rating per completed order, by
 * its own customer: 1 to 5 stars, optional quick reasons and a comment. For the shop only, never shown on the site.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->json('reasons')->nullable();
            $table->string('comment', 500)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_ratings');
    }
};
