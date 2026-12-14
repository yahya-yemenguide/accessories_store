<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_sections', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('section_key', 100);
            $table->foreignId('page_id')->nullable();
            $table->string('component_type', 80);
            $table->string('title', 255)->nullable();
            $table->string('subtitle', 255)->nullable();
            $table->text('description')->nullable();
            $table->json('content_data');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('schema_version')->default(1);
            $table->foreignId('updated_by')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['section_key'], 'unique_content_sections_d954afe54e');
            $table->index(['page_id', 'is_visible', 'sort_order'], 'index_content_sections_0d8593fe86');
            $table->foreign('page_id', 'fk_content_sections_468dbf2c1f')->references('id')->on('content_pages')->restrictOnDelete();
            $table->foreign('updated_by', 'fk_content_sections_0b61307adf')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_sections');
    }
};
