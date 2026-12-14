<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('parent_id')->nullable();
            $table->string('name', 255);
            $table->string('slug', 191);
            $table->text('description')->nullable();
            $table->string('cover_image', 255)->nullable();
            $table->string('icon', 80)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->foreignId('status_id');
            $table->foreignId('created_by')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->unique(['slug'], 'unique_categories_13872e2fff');
            $table->index(['parent_id', 'is_visible', 'sort_order'], 'index_categories_ae0721305c');
            $table->foreign('parent_id', 'fk_categories_8c066446cb')->references('id')->on('categories')->restrictOnDelete();
            $table->foreign('status_id', 'fk_categories_9cca2e22be')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('created_by', 'fk_categories_d302810389')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
