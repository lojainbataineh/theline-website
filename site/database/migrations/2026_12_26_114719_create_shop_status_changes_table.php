<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The shop status (open, busy, paused) replaces the "receiving orders" switch. The switch's current value is
     * carried over: on becomes open, off becomes paused. Every later change is recorded here.
     */
    public function up(): void
    {
        Schema::create('shop_status_changes', function (Blueprint $table) {
            $table->id();
            $table->string('status', 16);
            $table->unsignedSmallInteger('extra_minutes')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 16);
            $table->timestamp('created_at')->useCurrent()->index();
        });

        $old = DB::table('shop_settings')->where('key', 'receiving_orders')->value('value');
        $receiving = $old === null ? true : (bool) json_decode($old, true);

        DB::table('shop_settings')->updateOrInsert(['key' => 'shop_status'], [
            'value' => json_encode([
                'status' => $receiving ? 'open' : 'paused',
                'extra_minutes' => null,
                'ends_at' => null,
                'changed_by' => null,
                'changed_by_name' => null,
                'changed_at' => now()->toIso8601String(),
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('shop_settings')->where('key', 'receiving_orders')->delete();
        DB::table('shop_status_changes')->insert(['status' => $receiving ? 'open' : 'paused', 'source' => 'migration', 'created_at' => now()]);

        Cache::forget('shop_settings');
    }

    /**
     * Back to the switch: open and busy become on, paused becomes off.
     */
    public function down(): void
    {
        $saved = json_decode((string) DB::table('shop_settings')->where('key', 'shop_status')->value('value'), true);

        DB::table('shop_settings')->updateOrInsert(['key' => 'receiving_orders'], [
            'value' => json_encode(($saved['status'] ?? 'open') !== 'paused'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('shop_settings')->where('key', 'shop_status')->delete();
        Cache::forget('shop_settings');

        Schema::dropIfExists('shop_status_changes');
    }
};
