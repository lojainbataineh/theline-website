<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A customer's message keeps when the shop answered it and how (WhatsApp or email). The shop writes and sends the
 * answer in WhatsApp or its mail app; the site only remembers that it was answered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->timestamp('replied_at')->nullable()->after('read_at');
            $table->string('replied_via', 10)->nullable()->after('replied_at');
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn(['replied_at', 'replied_via']);
        });
    }
};
