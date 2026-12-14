<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_user_states', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('message_id');
            $table->foreignId('user_id');
            $table->dateTime('hidden_at');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['message_id', 'user_id'], 'unique_message_user_states_6a4862cc04');
            $table->foreign('message_id', 'fk_message_user_states_318ce51eb4')->references('id')->on('messages')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_message_user_states_239f1effad')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_user_states');
    }
};
