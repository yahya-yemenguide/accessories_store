<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('conversation_id');
            $table->foreignId('sender_id')->nullable();
            $table->string('sender_type', 30);
            $table->foreignId('reply_to_id')->nullable();
            $table->foreignId('order_id')->nullable();
            $table->string('message_type', 30);
            $table->text('message_body')->nullable();
            $table->string('attachment_path', 500)->nullable();
            $table->string('attachment_name', 255)->nullable();
            $table->string('attachment_mime', 100)->nullable();
            $table->unsignedBigInteger('attachment_size')->nullable();
            $table->dateTime('edited_at')->nullable();
            $table->dateTime('deleted_for_everyone_at')->nullable();
            $table->dateTime('sent_at');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['conversation_id', 'sent_at'], 'index_messages_d0c0b64c7c');
            $table->foreign('conversation_id', 'fk_messages_9f9de673d8')->references('id')->on('conversations')->restrictOnDelete();
            $table->foreign('sender_id', 'fk_messages_10d8f1021a')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('reply_to_id', 'fk_messages_5d750d5e10')->references('id')->on('messages')->restrictOnDelete();
            $table->foreign('order_id', 'fk_messages_5fc7d5400e')->references('id')->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
