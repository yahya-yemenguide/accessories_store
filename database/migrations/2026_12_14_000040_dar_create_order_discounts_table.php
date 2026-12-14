<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_discounts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('order_id');
            $table->foreignId('order_item_id')->nullable();
            $table->foreignId('offer_id')->nullable();
            $table->foreignId('redemption_id')->nullable();
            $table->string('offer_name_snapshot', 255);
            $table->string('discount_scope', 30);
            $table->string('discount_type', 30);
            $table->decimal('discount_value', 18, 2);
            $table->decimal('discount_amount', 18, 2);
            $table->json('rule_snapshot');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['order_id', 'order_item_id'], 'index_order_discounts_e37ccfc70c');
            $table->foreign('order_id', 'fk_order_discounts_8b4f4ecb21')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('order_item_id', 'fk_order_discounts_d1dc681533')->references('id')->on('order_items')->restrictOnDelete();
            $table->foreign('offer_id', 'fk_order_discounts_d3bfd03921')->references('id')->on('offers')->restrictOnDelete();
            $table->foreign('redemption_id', 'fk_order_discounts_a59aa9c681')->references('id')->on('offer_redemptions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_discounts');
    }
};
