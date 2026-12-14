<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('user_id');
            $table->string('label', 80);
            $table->string('country', 80);
            $table->foreignId('region_id');
            $table->foreignId('area_id')->nullable();
            $table->string('city', 120);
            $table->string('district', 120);
            $table->string('street', 255)->nullable();
            $table->string('landmark', 255)->nullable();
            $table->string('building', 80)->nullable();
            $table->string('floor', 40)->nullable();
            $table->string('apartment', 40)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_default')->default(false);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['user_id', 'is_default'], 'index_customer_addresses_80be6c70f7');
            $table->foreign('user_id', 'fk_customer_addresses_73a8c1dbce')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('region_id', 'fk_customer_addresses_6a107a991f')->references('id')->on('delivery_regions')->restrictOnDelete();
            $table->foreign('area_id', 'fk_customer_addresses_04f9314c11')->references('id')->on('delivery_areas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};
