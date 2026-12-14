<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_status_history', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('payment_id');
            $table->foreignId('from_status_id')->nullable();
            $table->foreignId('to_status_id');
            $table->foreignId('changed_by')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('created_at');
            $table->index(['payment_id', 'created_at'], 'index_payment_status_history_2f75a1ed4f');
            $table->foreign('payment_id', 'fk_payment_status_history_918e661111')->references('id')->on('payments')->restrictOnDelete();
            $table->foreign('from_status_id', 'fk_payment_status_history_6b1def134f')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('to_status_id', 'fk_payment_status_history_c209592ab8')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('changed_by', 'fk_payment_status_history_825a50a689')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_status_history');
    }
};
