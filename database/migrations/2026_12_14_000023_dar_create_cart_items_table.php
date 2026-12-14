<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('cart_id');
            $table->foreignId('variant_id');
            $table->unsignedInteger('quantity');
            $table->boolean('is_selected')->default(true);
            $table->dateTime('added_at');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['cart_id', 'variant_id'], 'unique_cart_items_a82fcbc93d');
            $table->foreign('cart_id', 'fk_cart_items_d938535e74')->references('id')->on('carts')->cascadeOnDelete();
            $table->foreign('variant_id', 'fk_cart_items_1921867f3a')->references('id')->on('product_variants')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
