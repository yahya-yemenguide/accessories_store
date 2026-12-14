<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('category_id');
            $table->string('name', 255);
            $table->string('slug', 191);
            $table->string('sku', 100);
            $table->text('description');
            $table->string('material', 255)->nullable();
            $table->text('specifications')->nullable();
            $table->decimal('cost_price', 18, 2);
            $table->decimal('selling_price', 18, 2);
            $table->unsignedInteger('low_stock_threshold')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->foreignId('status_id');
            $table->dateTime('published_at')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->unique(['slug'], 'unique_products_27ca020354');
            $table->unique(['sku'], 'unique_products_7c811ed3c0');
            $table->index(['category_id', 'is_visible'], 'index_products_e9a9d50771');
            $table->index(['is_visible', 'is_featured'], 'index_products_f5fb39dc63');
            $table->index(['published_at'], 'index_products_1b0cea5bb7');
            $table->foreign('category_id', 'fk_products_38a19bf099')->references('id')->on('categories')->restrictOnDelete();
            $table->foreign('status_id', 'fk_products_04642ade3b')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('created_by', 'fk_products_b09b9f3727')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
