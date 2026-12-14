<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_page_blocks', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('page_id');
            $table->foreignId('parent_id')->nullable();
            $table->string('block_type', 80);
            $table->string('title', 255)->nullable();
            $table->json('block_data');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['page_id', 'parent_id', 'sort_order'], 'index_content_page_blocks_ef8309da0d');
            $table->foreign('page_id', 'fk_content_page_blocks_85b0a16efb')->references('id')->on('content_pages')->cascadeOnDelete();
            $table->foreign('parent_id', 'fk_content_page_blocks_fbefa68c5b')->references('id')->on('content_page_blocks')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_page_blocks');
    }
};
