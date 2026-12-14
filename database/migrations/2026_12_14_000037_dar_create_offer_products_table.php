<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_products', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('offer_id');
            $table->foreignId('product_id');
            $table->string('target_role', 30);
            $table->unsignedInteger('required_quantity')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['offer_id', 'product_id', 'target_role'], 'unique_offer_products_a2d379f2e2');
            $table->foreign('offer_id', 'fk_offer_products_57d081722a')->references('id')->on('offers')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_offer_products_b5f6fefe82')->references('id')->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_products');
    }
};
