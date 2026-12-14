<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_reservations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('variant_id');
            $table->foreignId('order_item_id')->nullable();
            $table->foreignId('return_request_id')->nullable();
            $table->unsignedInteger('quantity');
            $table->foreignId('status_id');
            $table->dateTime('reserved_at');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->dateTime('consumed_at')->nullable();
            $table->text('release_reason')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['variant_id', 'status_id', 'expires_at'], 'index_inventory_reservations_fd3ccc4b01');
            $table->index(['order_item_id'], 'index_inventory_reservations_c90c6c7306');
            $table->index(['return_request_id'], 'index_inventory_reservations_b6509a361a');
            $table->foreign('variant_id', 'fk_inventory_reservations_0a3fa814b9')->references('id')->on('product_variants')->restrictOnDelete();
            $table->foreign('order_item_id', 'fk_inventory_reservations_c90c6c7306')->references('id')->on('order_items')->restrictOnDelete();
            $table->foreign('return_request_id', 'fk_inventory_reservations_b6509a361a')->references('id')->on('return_requests')->restrictOnDelete();
            $table->foreign('status_id', 'fk_inventory_reservations_7c5e8a8e9b')->references('id')->on('statuses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_reservations');
    }
};
