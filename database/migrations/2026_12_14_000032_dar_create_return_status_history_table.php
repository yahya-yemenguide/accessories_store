<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_status_history', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('return_request_id');
            $table->foreignId('from_status_id')->nullable();
            $table->foreignId('to_status_id');
            $table->foreignId('changed_by')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('created_at');
            $table->index(['return_request_id', 'created_at'], 'index_return_status_history_014118f89c');
            $table->foreign('return_request_id', 'fk_return_status_history_2e81aa981c')->references('id')->on('return_requests')->restrictOnDelete();
            $table->foreign('from_status_id', 'fk_return_status_history_8a46027ea3')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('to_status_id', 'fk_return_status_history_d9af7aafd0')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('changed_by', 'fk_return_status_history_378b086eec')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_status_history');
    }
};
