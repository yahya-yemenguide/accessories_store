<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_requests', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('return_number', 80);
            $table->foreignId('order_item_id');
            $table->foreignId('requested_by');
            $table->foreignId('conversation_id')->nullable();
            $table->string('type', 30);
            $table->foreignId('status_id');
            $table->unsignedInteger('quantity');
            $table->text('reason');
            $table->foreignId('replacement_variant_id')->nullable();
            $table->unsignedInteger('replacement_quantity')->nullable();
            $table->string('replacement_name_snapshot', 255)->nullable();
            $table->decimal('replacement_unit_price', 18, 2)->nullable();
            $table->decimal('replacement_unit_cost', 18, 2)->nullable();
            $table->decimal('original_value', 18, 2);
            $table->decimal('price_difference', 18, 2)->default(0);
            $table->string('condition', 80)->nullable();
            $table->unsignedInteger('restocked_quantity')->default(0);
            $table->text('admin_note')->nullable();
            $table->foreignId('processed_by')->nullable();
            $table->dateTime('received_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['return_number'], 'unique_return_requests_ffe256f56f');
            $table->index(['order_item_id', 'status_id'], 'index_return_requests_93b6467394');
            $table->foreign('order_item_id', 'fk_return_requests_661769f854')->references('id')->on('order_items')->restrictOnDelete();
            $table->foreign('requested_by', 'fk_return_requests_3cdc14e933')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('conversation_id', 'fk_return_requests_122a101665')->references('id')->on('conversations')->restrictOnDelete();
            $table->foreign('status_id', 'fk_return_requests_9804ae07de')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('replacement_variant_id', 'fk_return_requests_aa7755e183')->references('id')->on('product_variants')->restrictOnDelete();
            $table->foreign('processed_by', 'fk_return_requests_79e32a50d7')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_requests');
    }
};
