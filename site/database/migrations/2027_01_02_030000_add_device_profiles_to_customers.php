<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A phone number is no longer a key: without a WhatsApp code it proves nothing, so a profile belongs to one
     * device (App\Shop\CustomerSession) and two profiles may carry the same phone.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->index('phone');
            $table->char('device_hash', 64)->nullable()->unique()->after('phone');
        });
    }

    /**
     * Fails while two profiles carry the same phone: they must be merged by hand first.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['device_hash']);
            $table->dropColumn('device_hash');
            $table->dropIndex(['phone']);
            $table->unique('phone');
        });
    }
};
