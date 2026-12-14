<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('order_id');
            $table->foreignId('payment_id');
            $table->foreignId('return_request_id')->nullable();
            $table->string('refund_number', 80);
            $table->decimal('amount', 18, 2);
            $table->string('currency_code', 3);
            $table->foreignId('status_id');
            $table->string('refund_method', 30);
            $table->string('transaction_reference', 120)->nullable();
            $table->string('proof_path', 500)->nullable();
            $table->text('reason');
            $table->foreignId('processed_by')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['refund_number'], 'unique_refunds_0747c3c848');
            $table->index(['order_id', 'status_id'], 'index_refunds_c0904ffacc');
            $table->foreign('order_id', 'fk_refunds_3f2d655f85')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('payment_id', 'fk_refunds_206e63a435')->references('id')->on('payments')->restrictOnDelete();
            $table->foreign('return_request_id', 'fk_refunds_9342a49c07')->references('id')->on('return_requests')->restrictOnDelete();
            $table->foreign('status_id', 'fk_refunds_d110f4d7a6')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('processed_by', 'fk_refunds_6d5bdfffcc')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
