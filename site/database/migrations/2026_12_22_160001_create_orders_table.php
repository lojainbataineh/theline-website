<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Orders as Baianati Platform saves them: the channel (a table order is pickup + table + sales unit), the
     * address and band fee for delivery, the car for a street unit, the per-person fee for QR table orders,
     * totals, payment and status.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->string('reference', 16)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('customer_name', 80);
            $table->string('customer_phone', 20);
            $table->string('channel', 20);
            $table->string('delivery_method', 20);
            $table->foreignId('sales_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sales_unit_name', 60)->nullable();
            $table->string('table_code', 60)->nullable();
            $table->json('address')->nullable();
            $table->decimal('distance_km', 6, 2)->nullable();
            $table->string('car_type', 40)->nullable();
            $table->string('car_color', 40)->nullable();
            $table->unsignedSmallInteger('people')->default(0);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('person_fee', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('payment_method', 20);
            $table->string('payment_status', 20);
            $table->string('receipt_path')->nullable();
            $table->string('payment_reference', 60)->nullable();
            $table->string('payment_note', 300)->nullable();
            $table->timestamp('payment_reviewed_at')->nullable();
            $table->foreignId('payment_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('prep_minutes')->default(0);
            $table->string('status', 20)->default('pending');
            $table->string('locale', 5)->default('ar');
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['customer_id', 'created_at']);
            $table->index(['payment_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
