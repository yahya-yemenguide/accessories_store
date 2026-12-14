<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('ticket_number', 80);
            $table->foreignId('user_id')->nullable();
            $table->foreignId('order_id')->nullable();
            $table->string('sender_name', 255);
            $table->string('sender_phone', 40)->nullable();
            $table->string('sender_email', 255)->nullable();
            $table->string('ticket_type', 40);
            $table->string('subject', 255);
            $table->text('message');
            $table->foreignId('status_id');
            $table->string('priority', 30)->default('normal');
            $table->foreignId('assigned_to')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['ticket_number'], 'unique_support_tickets_313fd5ab16');
            $table->index(['status_id', 'created_at'], 'index_support_tickets_65870feea7');
            $table->index(['user_id', 'created_at'], 'index_support_tickets_8cc0b1bf80');
            $table->foreign('user_id', 'fk_support_tickets_b9555055f6')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('order_id', 'fk_support_tickets_05705bd3e0')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('status_id', 'fk_support_tickets_b863a1a537')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('assigned_to', 'fk_support_tickets_8fbd8271f5')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
