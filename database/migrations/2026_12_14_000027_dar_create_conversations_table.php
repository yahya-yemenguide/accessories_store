<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('customer_id');
            $table->foreignId('order_id')->nullable();
            $table->string('subject', 255)->nullable();
            $table->foreignId('status_id');
            $table->foreignId('assigned_to')->nullable();
            $table->dateTime('last_message_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['customer_id', 'last_message_at'], 'index_conversations_9598f5a2f8');
            $table->index(['assigned_to', 'status_id'], 'index_conversations_67dadfbc48');
            $table->foreign('customer_id', 'fk_conversations_212f6dd354')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('order_id', 'fk_conversations_2763e7c324')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('status_id', 'fk_conversations_022d96b2ea')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('assigned_to', 'fk_conversations_2fb1998d15')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
