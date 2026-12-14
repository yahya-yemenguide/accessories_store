<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('order_id');
            $table->foreignId('variant_id');
            $table->string('product_name', 255);
            $table->string('sku_snapshot', 100);
            $table->string('color_name', 255);
            $table->string('size_name', 255);
            $table->string('image_path_snapshot', 500)->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_cost', 18, 2);
            $table->decimal('unit_price', 18, 2);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2);
            $table->boolean('is_gift')->default(false);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['order_id', 'variant_id'], 'index_order_items_ecce83eb59');
            $table->foreign('order_id', 'fk_order_items_5fb7f3422a')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('variant_id', 'fk_order_items_3c8365c750')->references('id')->on('product_variants')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
