<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_likes', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('review_id');
            $table->foreignId('user_id');
            $table->dateTime('created_at');
            $table->unique(['review_id', 'user_id'], 'unique_review_likes_bb0102c293');
            $table->foreign('review_id', 'fk_review_likes_b0968655fb')->references('id')->on('reviews')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_review_likes_54ec1eed01')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_likes');
    }
};
