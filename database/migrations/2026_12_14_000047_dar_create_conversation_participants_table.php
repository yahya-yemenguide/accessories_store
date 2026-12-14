<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_participants', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('conversation_id');
            $table->foreignId('user_id');
            $table->foreignId('last_read_message_id')->nullable();
            $table->dateTime('last_read_at')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_archived')->default(false);
            $table->dateTime('joined_at');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['conversation_id', 'user_id'], 'unique_conversation_participants_0d4aa0b60b');
            $table->index(['user_id', 'is_archived'], 'index_conversation_participants_86de75f39e');
            $table->foreign('conversation_id', 'fk_conversation_participants_825d1764ce')->references('id')->on('conversations')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_conversation_participants_96ab849891')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('last_read_message_id', 'fk_conversation_participants_c2827b7738')->references('id')->on('messages')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_participants');
    }
};
