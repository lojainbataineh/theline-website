<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The dashboard app no longer signs in to the web admin with a single-use link: the panel shows the normal login
 * page each time it opens (docs/MIGRATION-LOG.md). The links table and every link still in it go.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('admin_login_links');
    }

    public function down(): void
    {
        Schema::create('admin_login_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }
};
