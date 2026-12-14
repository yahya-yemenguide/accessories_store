<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('product_id');
            $table->dateTime('created_at');
            $table->unique(['user_id', 'product_id'], 'unique_favorites_fe5665054f');
            $table->foreign('user_id', 'fk_favorites_a3e588d213')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_favorites_3416f4a09b')->references('id')->on('products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
