<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_transitions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('group_id');
            $table->foreignId('from_status_id');
            $table->foreignId('to_status_id');
            $table->foreignId('permission_id')->nullable();
            $table->string('action_key', 100);
            $table->json('condition_rules')->nullable();
            $table->string('button_label', 255);
            $table->boolean('requires_note')->default(false);
            $table->boolean('requires_confirmation')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['group_id', 'from_status_id', 'to_status_id', 'action_key'], 'unique_status_transitions_f49de4bb3f');
            $table->foreign('group_id', 'fk_status_transitions_c8f2700dd5')->references('id')->on('status_groups')->restrictOnDelete();
            $table->foreign('from_status_id', 'fk_status_transitions_bf0424d275')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('to_status_id', 'fk_status_transitions_637e88bfda')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('permission_id', 'fk_status_transitions_da8130b06f')->references('id')->on('permissions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_transitions');
    }
};
