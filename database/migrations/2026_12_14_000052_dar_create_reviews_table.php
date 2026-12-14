<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('product_id')->nullable();
            $table->foreignId('order_item_id')->nullable();
            $table->foreignId('parent_id')->nullable();
            $table->string('review_type', 30);
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('body');
            $table->string('image_path', 500)->nullable();
            $table->foreignId('status_id');
            $table->boolean('is_pinned')->default(false);
            $table->foreignId('moderated_by')->nullable();
            $table->dateTime('moderated_at')->nullable();
            $table->text('moderation_reason')->nullable();
            $table->dateTime('edited_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['product_id', 'status_id', 'created_at'], 'index_reviews_ac08fd6970');
            $table->index(['parent_id', 'created_at'], 'index_reviews_527c8a4266');
            $table->index(['user_id', 'order_item_id'], 'index_reviews_552adaa38c');
            $table->foreign('user_id', 'fk_reviews_5a48934192')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('product_id', 'fk_reviews_b64c21f554')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('order_item_id', 'fk_reviews_b2e8e32b95')->references('id')->on('order_items')->restrictOnDelete();
            $table->foreign('parent_id', 'fk_reviews_1bf2d89853')->references('id')->on('reviews')->restrictOnDelete();
            $table->foreign('status_id', 'fk_reviews_8c05104661')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('moderated_by', 'fk_reviews_71334608af')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
