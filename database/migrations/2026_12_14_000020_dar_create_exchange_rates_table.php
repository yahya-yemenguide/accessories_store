<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('base_currency', 3);
            $table->string('quote_currency', 3);
            $table->string('market', 20);
            $table->decimal('rate', 20, 8);
            $table->string('source_type', 30);
            $table->string('source_name', 255)->nullable();
            $table->dateTime('effective_at');
            $table->foreignId('created_by')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['base_currency', 'quote_currency', 'market', 'effective_at'], 'index_exchange_rates_ef924de5df');
            $table->foreign('created_by', 'fk_exchange_rates_6f3788ddcd')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
