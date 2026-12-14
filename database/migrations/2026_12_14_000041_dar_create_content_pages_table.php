<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_pages', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 191);
            $table->text('description')->nullable();
            $table->string('template_key', 80);
            $table->foreignId('status_id');
            $table->string('seo_title', 255)->nullable();
            $table->text('seo_description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->dateTime('published_at')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->foreignId('updated_by')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->unique(['slug'], 'unique_content_pages_99e7cb0d2b');
            $table->index(['status_id', 'published_at'], 'index_content_pages_877621a55c');
            $table->foreign('status_id', 'fk_content_pages_a6dbc7c8ef')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('created_by', 'fk_content_pages_b22a5d023c')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('updated_by', 'fk_content_pages_19da3f0468')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_pages');
    }
};
