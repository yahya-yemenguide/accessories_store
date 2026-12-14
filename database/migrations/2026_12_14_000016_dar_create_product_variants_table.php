<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('product_id');
            $table->foreignId('color_id');
            $table->foreignId('size_id');
            $table->string('sku', 100);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->decimal('cost_price', 18, 2)->nullable();
            $table->decimal('selling_price', 18, 2)->nullable();
            $table->unsignedInteger('low_stock_threshold')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->unique(['sku'], 'unique_product_variants_421447e3d9');
            $table->unique(['product_id', 'color_id', 'size_id'], 'unique_product_variants_8b25b2befa');
            $table->foreign('product_id', 'fk_product_variants_6b78655f34')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('color_id', 'fk_product_variants_c43f5ef4d4')->references('id')->on('colors')->restrictOnDelete();
            $table->foreign('size_id', 'fk_product_variants_b2f1f68ed7')->references('id')->on('sizes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
