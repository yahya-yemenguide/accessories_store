<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statuses', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('group_id');
            $table->string('name', 255);
            $table->string('code', 80);
            $table->string('behavior_key', 80);
            $table->string('color', 20);
            $table->string('icon', 80);
            $table->text('description')->nullable();
            $table->text('customer_message')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_initial')->default(false);
            $table->boolean('is_final')->default(false);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_visible_to_customer')->default(true);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['group_id', 'code'], 'unique_statuses_be31c26d7b');
            $table->index(['group_id', 'is_active', 'sort_order'], 'index_statuses_bebe998604');
            $table->foreign('group_id', 'fk_statuses_537d020f15')->references('id')->on('status_groups')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statuses');
    }
};
