<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_areas', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('region_id');
            $table->string('name', 255);
            $table->decimal('delivery_fee', 18, 2)->nullable();
            $table->unsignedInteger('estimated_delivery_hours')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['region_id', 'name'], 'unique_delivery_areas_38380d5d9e');
            $table->foreign('region_id', 'fk_delivery_areas_645ab2bfe3')->references('id')->on('delivery_regions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_areas');
    }
};
