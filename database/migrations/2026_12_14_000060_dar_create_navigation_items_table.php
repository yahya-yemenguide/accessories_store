<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigation_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('menu_id');
            $table->foreignId('parent_id')->nullable();
            $table->string('label', 255);
            $table->string('icon', 80)->nullable();
            $table->string('target_type', 30);
            $table->string('route_key', 120)->nullable();
            $table->foreignId('page_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->foreignId('product_id')->nullable();
            $table->foreignId('offer_id')->nullable();
            $table->foreignId('section_id')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->foreignId('permission_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['menu_id', 'parent_id', 'sort_order'], 'index_navigation_items_181e5ed70f');
            $table->foreign('menu_id', 'fk_navigation_items_09e1fb6cd6')->references('id')->on('navigation_menus')->cascadeOnDelete();
            $table->foreign('parent_id', 'fk_navigation_items_31dd3abc48')->references('id')->on('navigation_items')->restrictOnDelete();
            $table->foreign('page_id', 'fk_navigation_items_50936fe69c')->references('id')->on('content_pages')->restrictOnDelete();
            $table->foreign('category_id', 'fk_navigation_items_78937f30da')->references('id')->on('categories')->restrictOnDelete();
            $table->foreign('product_id', 'fk_navigation_items_baf2195b11')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('offer_id', 'fk_navigation_items_d113d3f03b')->references('id')->on('offers')->restrictOnDelete();
            $table->foreign('section_id', 'fk_navigation_items_6123819396')->references('id')->on('content_sections')->restrictOnDelete();
            $table->foreign('permission_id', 'fk_navigation_items_c659685670')->references('id')->on('permissions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
    }
};
