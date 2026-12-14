<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('name', 255);
            $table->string('event_code', 100);
            $table->string('channel', 30);
            $table->string('recipient_type', 40);
            $table->string('title_template', 255);
            $table->text('body_template');
            $table->json('available_variables');
            $table->string('icon', 80)->nullable();
            $table->string('color', 20)->nullable();
            $table->string('action_route_key', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['event_code', 'channel', 'recipient_type'], 'unique_notification_templates_eb0b11dd59');
            $table->foreign('updated_by', 'fk_notification_templates_3548088a81')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};
