<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Loyalty points by amount paid (FEATURE-REVIEW item 13).
 *
 * - loyalty_rewards: what a customer can take for their points (a JOD discount, a free menu item, free delivery).
 * - loyalty_entries: the points record. One row per earn, reserve, spend, release, reverse or manual change; never
 *   edited. A customer's balance is the sum of their rows. `key` is unique, so a repeated request cannot add a row twice.
 * - orders: the rule and the points saved when the order is placed, the reward used and what it gave.
 * - order_lines: `reward` marks the free item of a reward.
 * - users: the "manage loyalty" permission, off by default, given per owner account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_rewards', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->unsignedInteger('points');
            $table->string('name_ar', 80);
            $table->string('name_en', 80)->nullable();
            $table->string('text_ar', 300)->nullable();
            $table->string('text_en', 300)->nullable();
            $table->string('image')->nullable();
            // A discount reward's value in fils (1 JOD = 1000 fils)
            $table->unsignedInteger('discount_fils')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('per_customer_limit')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('loyalty_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->integer('points');
            $table->string('key', 80)->unique();
            $table->string('reason', 300)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['customer_id', 'id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            // null = the system was off when the order was placed, or the order is older than this step
            $table->unsignedInteger('loyalty_points')->nullable()->after('total');
            $table->json('loyalty_rule')->nullable()->after('loyalty_points');
            $table->foreignId('reward_id')->nullable()->after('loyalty_rule')->constrained('loyalty_rewards')->nullOnDelete();
            $table->json('reward')->nullable()->after('reward_id');
            $table->unsignedInteger('reward_points')->default(0)->after('reward');
            // What the reward gave, in JOD: the discount, the free item's menu price or the delivery fee
            $table->decimal('reward_value', 10, 2)->default(0)->after('reward_points');
        });

        Schema::table('order_lines', function (Blueprint $table) {
            $table->boolean('reward')->default(false)->after('list_price');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('manage_loyalty')->default(false)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('manage_loyalty'));
        Schema::table('order_lines', fn (Blueprint $table) => $table->dropColumn('reward'));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reward_id');
            $table->dropColumn(['loyalty_points', 'loyalty_rule', 'reward', 'reward_points', 'reward_value']);
        });
        Schema::dropIfExists('loyalty_entries');
        Schema::dropIfExists('loyalty_rewards');
    }
};
