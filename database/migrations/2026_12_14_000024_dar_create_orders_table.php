<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('order_number', 80);
            $table->foreignId('user_id');
            $table->foreignId('source_cart_id')->nullable();
            $table->foreignId('status_id');
            $table->foreignId('payment_status_id');
            $table->string('payment_method', 30);
            $table->string('currency_code', 3)->default('YER');
            $table->string('display_currency', 3)->default('YER');
            $table->foreignId('exchange_rate_id')->nullable();
            $table->decimal('exchange_rate_snapshot', 20, 8)->nullable();
            $table->string('exchange_market', 20)->nullable();
            $table->decimal('subtotal', 18, 2);
            $table->decimal('discount_total', 18, 2)->default(0);
            $table->decimal('delivery_fee', 18, 2)->default(0);
            $table->decimal('delivery_discount', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2);
            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->string('idempotency_key', 100);
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('delivery_method', 30);
            $table->foreignId('customer_address_id')->nullable();
            $table->string('recipient_name', 255);
            $table->string('recipient_phone', 40);
            $table->string('recipient_phone_alt', 40)->nullable();
            $table->foreignId('region_id')->nullable();
            $table->foreignId('area_id')->nullable();
            $table->json('address_snapshot')->nullable();
            $table->string('schedule_mode', 30);
            $table->dateTime('requested_at')->nullable();
            $table->dateTime('appointment_confirmed_at')->nullable();
            $table->string('pickup_location', 500)->nullable();
            $table->text('delivery_notes')->nullable();
            $table->foreignId('appointment_confirmed_by')->nullable();
            $table->dateTime('dispatched_at')->nullable();
            $table->dateTime('received_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['order_number'], 'unique_orders_4cf699f807');
            $table->unique(['idempotency_key'], 'unique_orders_7b5e7fa6dd');
            $table->index(['user_id', 'created_at'], 'index_orders_9a35af7b87');
            $table->index(['status_id', 'created_at'], 'index_orders_2d2177fc3b');
            $table->index(['payment_status_id', 'created_at'], 'index_orders_d10e86116b');
            $table->foreign('user_id', 'fk_orders_add110fcb4')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('source_cart_id', 'fk_orders_dd247ec546')->references('id')->on('carts')->restrictOnDelete();
            $table->foreign('status_id', 'fk_orders_4871e6b3f3')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('payment_status_id', 'fk_orders_14dd44c5b0')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('exchange_rate_id', 'fk_orders_7d3a1e6f66')->references('id')->on('exchange_rates')->restrictOnDelete();
            $table->foreign('customer_address_id', 'fk_orders_f29419b90c')->references('id')->on('customer_addresses')->nullOnDelete();
            $table->foreign('region_id', 'fk_orders_819790f29a')->references('id')->on('delivery_regions')->restrictOnDelete();
            $table->foreign('area_id', 'fk_orders_ed865d0260')->references('id')->on('delivery_areas')->restrictOnDelete();
            $table->foreign('appointment_confirmed_by', 'fk_orders_50ee90f42d')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
