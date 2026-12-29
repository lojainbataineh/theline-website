<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * «فروعنا»: the shop's branches (Baianati Platform had a branches page and the link was ON, admin-audit.md). The Line
 * has one branch, in Irbid: it is added here from the shop's own contact details (config/shop.php contact.*), so the
 * page is right from the first day. More branches are added from the web admin or the app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 120);
            $table->string('name_en', 120)->nullable();
            $table->string('address_ar', 200);
            $table->string('address_en', 200)->nullable();
            $table->string('hours_ar', 120)->nullable();
            $table->string('hours_en', 120)->nullable();
            $table->string('phone', 20)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        DB::table('branches')->insert([
            'name_ar' => 'ذا لاين كوفي هاوس — إربد',
            'name_en' => 'The Line Coffee House — Irbid',
            'address_ar' => (string) config('shop.contact.address.ar'),
            'address_en' => (string) config('shop.contact.address.en'),
            'hours_ar' => config('shop.contact.hours.ar'),
            'hours_en' => config('shop.contact.hours.en'),
            'phone' => config('shop.contact.phone'),
            'lat' => config('shop.contact.map.lat'),
            'lng' => config('shop.contact.map.lng'),
            'sort' => 1,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
