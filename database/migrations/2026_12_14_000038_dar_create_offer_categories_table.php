<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_categories', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('offer_id');
            $table->foreignId('category_id');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['offer_id', 'category_id'], 'unique_offer_categories_60052cfabc');
            $table->foreign('offer_id', 'fk_offer_categories_ba6688bd72')->references('id')->on('offers')->cascadeOnDelete();
            $table->foreign('category_id', 'fk_offer_categories_8fa58d3c90')->references('id')->on('categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_categories');
    }
};
