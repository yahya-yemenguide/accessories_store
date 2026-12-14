<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('order_id');
            $table->foreignId('return_request_id')->nullable();
            $table->unsignedInteger('attempt_number');
            $table->foreignId('wallet_account_id')->nullable();
            $table->string('method', 30);
            $table->foreignId('status_id');
            $table->decimal('amount', 18, 2);
            $table->string('currency_code', 3);
            $table->decimal('exchange_rate_snapshot', 20, 8)->nullable();
            $table->string('transfer_reference', 120)->nullable();
            $table->string('approved_reference_key', 64)->nullable();
            $table->string('proof_path', 500)->nullable();
            $table->string('wallet_name_snapshot', 255)->nullable();
            $table->string('account_number_snapshot', 100)->nullable();
            $table->dateTime('submitted_at');
            $table->foreignId('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['approved_reference_key'], 'unique_payments_6dec1eb831');
            $table->unique(['order_id', 'attempt_number'], 'unique_payments_1f1309daba');
            $table->index(['status_id', 'submitted_at'], 'index_payments_dc2a91ed95');
            $table->index(['wallet_account_id', 'transfer_reference'], 'index_payments_a25a41fa5f');
            $table->foreign('order_id', 'fk_payments_551d8aa825')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('return_request_id', 'fk_payments_2aca1eace6')->references('id')->on('return_requests')->restrictOnDelete();
            $table->foreign('wallet_account_id', 'fk_payments_5c213041fd')->references('id')->on('wallet_accounts')->restrictOnDelete();
            $table->foreign('status_id', 'fk_payments_2f53392ab7')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('reviewed_by', 'fk_payments_4b2aa8529d')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
