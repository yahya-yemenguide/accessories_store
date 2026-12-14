<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('actor_id')->nullable();
            $table->string('action_code', 100);
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('description');
            $table->string('result', 30);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('request_id', 100)->nullable();
            $table->dateTime('created_at');
            $table->index(['entity_type', 'entity_id'], 'index_audit_logs_899bd66dfd');
            $table->index(['actor_id', 'created_at'], 'index_audit_logs_da84ba6b76');
            $table->index(['action_code', 'created_at'], 'index_audit_logs_9ce0d00ed6');
            $table->foreign('actor_id', 'fk_audit_logs_f96cc0179d')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
