<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('variant_id');
            $table->string('movement_type', 40);
            $table->integer('quantity_delta');
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after');
            $table->decimal('unit_cost', 18, 2)->nullable();
            $table->foreignId('order_item_id')->nullable();
            $table->foreignId('return_request_id')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('performed_by')->nullable();
            $table->dateTime('created_at');
            $table->index(['variant_id', 'created_at'], 'index_inventory_movements_5c6c2d3454');
            $table->foreign('variant_id', 'fk_inventory_movements_0b808db383')->references('id')->on('product_variants')->restrictOnDelete();
            $table->foreign('order_item_id', 'fk_inventory_movements_6f012b1608')->references('id')->on('order_items')->restrictOnDelete();
            $table->foreign('return_request_id', 'fk_inventory_movements_2a05d5c932')->references('id')->on('return_requests')->restrictOnDelete();
            $table->foreign('performed_by', 'fk_inventory_movements_54d61ea517')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
