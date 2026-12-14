<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('name', 255);
            $table->string('code', 80);
            $table->text('description')->nullable();
            $table->string('offer_type', 40);
            $table->string('discount_type', 30);
            $table->decimal('discount_value', 18, 2)->default(0);
            $table->string('coupon_code', 100)->nullable();
            $table->decimal('minimum_order', 18, 2)->default(0);
            $table->decimal('maximum_discount', 18, 2)->nullable();
            $table->unsignedInteger('buy_quantity')->nullable();
            $table->unsignedInteger('reward_quantity')->nullable();
            $table->string('reward_method', 30)->nullable();
            $table->decimal('reward_value', 18, 2)->nullable();
            $table->decimal('bundle_price', 18, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->boolean('once_per_customer')->default(false);
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_stackable')->default(false);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->foreignId('status_id');
            $table->boolean('is_visible')->default(true);
            $table->string('artwork_path', 500)->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['code'], 'unique_offers_df041d4fb8');
            $table->unique(['coupon_code'], 'unique_offers_c29b7de6c1');
            $table->index(['status_id', 'starts_at', 'ends_at'], 'index_offers_3b51f27d1f');
            $table->foreign('status_id', 'fk_offers_353ae51eb3')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('created_by', 'fk_offers_43e97861c9')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
