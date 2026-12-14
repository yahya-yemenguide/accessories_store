<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertisements', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('media_type', 30);
            $table->string('media_path', 500);
            $table->string('thumbnail_path', 500)->nullable();
            $table->string('destination_type', 30);
            $table->foreignId('target_product_id')->nullable();
            $table->foreignId('target_category_id')->nullable();
            $table->foreignId('target_offer_id')->nullable();
            $table->foreignId('target_page_id')->nullable();
            $table->string('button_text', 255)->nullable();
            $table->string('device_type', 20)->default('all');
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->foreignId('status_id');
            $table->foreignId('created_by')->nullable();
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['status_id', 'starts_at', 'ends_at'], 'index_advertisements_3acd6d7e63');
            $table->foreign('target_product_id', 'fk_advertisements_e568780cf4')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('target_category_id', 'fk_advertisements_07ac647f20')->references('id')->on('categories')->restrictOnDelete();
            $table->foreign('target_offer_id', 'fk_advertisements_b930e97c75')->references('id')->on('offers')->restrictOnDelete();
            $table->foreign('target_page_id', 'fk_advertisements_566e056776')->references('id')->on('content_pages')->restrictOnDelete();
            $table->foreign('status_id', 'fk_advertisements_54e54f3f75')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('created_by', 'fk_advertisements_290758fe19')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advertisements');
    }
};
