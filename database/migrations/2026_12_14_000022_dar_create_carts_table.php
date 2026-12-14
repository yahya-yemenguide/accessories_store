<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('guest_token_hash', 64)->nullable();
            $table->foreignId('status_id');
            $table->dateTime('last_activity_at');
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['guest_token_hash'], 'unique_carts_7d4b1d5866');
            $table->index(['user_id', 'status_id'], 'index_carts_a354dac77b');
            $table->index(['expires_at'], 'index_carts_cb03b8b14a');
            $table->foreign('user_id', 'fk_carts_9c350c2335')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('status_id', 'fk_carts_bc21462d2c')->references('id')->on('statuses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
