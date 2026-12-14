<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_ticket_replies', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('ticket_id');
            $table->foreignId('sender_id')->nullable();
            $table->text('reply_text');
            $table->string('attachment_path', 500)->nullable();
            $table->boolean('is_internal_note')->default(false);
            $table->dateTime('sent_at');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['ticket_id', 'sent_at'], 'index_support_ticket_replies_1b14d7dfd8');
            $table->foreign('ticket_id', 'fk_support_ticket_replies_7118f56a97')->references('id')->on('support_tickets')->restrictOnDelete();
            $table->foreign('sender_id', 'fk_support_ticket_replies_62b788edbc')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_replies');
    }
};
