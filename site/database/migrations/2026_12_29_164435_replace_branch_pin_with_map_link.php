<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Branches keep a map link (https://…, as Google Maps shares it) instead of two coordinates: easier for the shop
 * than copying a latitude and a longitude. Existing pins become a Google Maps link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->string('map_url', 500)->nullable()->after('phone');
        });

        foreach (DB::table('branches')->whereNotNull('lat')->whereNotNull('lng')->get() as $branch) {
            DB::table('branches')->where('id', $branch->id)->update([
                'map_url' => 'https://www.google.com/maps/search/?api=1&query='.(float) $branch->lat.','.(float) $branch->lng,
            ]);
        }

        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['lat', 'lng']);
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->dropColumn('map_url');
        });
    }
};
