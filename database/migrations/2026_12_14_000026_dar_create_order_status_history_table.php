<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_history', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('order_id');
            $table->foreignId('from_status_id')->nullable();
            $table->foreignId('to_status_id');
            $table->foreignId('changed_by')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('created_at');
            $table->index(['order_id', 'created_at'], 'index_order_status_history_6926bf6448');
            $table->foreign('order_id', 'fk_order_status_history_10f70af259')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('from_status_id', 'fk_order_status_history_987811ca09')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('to_status_id', 'fk_order_status_history_a488aedb92')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('changed_by', 'fk_order_status_history_68e64a2cfc')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
    }
};
