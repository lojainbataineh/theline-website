<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sales units: every table and every street (car) spot has its own QR link (?table=<code>&source=qr).
     */
    public function up(): void
    {
        Schema::create('sales_units', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->unsignedInteger('number');
            $table->string('code', 60)->unique();
            $table->string('match_key', 60)->unique();
            $table->string('name', 60);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['kind', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_units');
    }
};
