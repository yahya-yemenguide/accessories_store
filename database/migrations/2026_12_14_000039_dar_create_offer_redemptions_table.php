<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_redemptions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('offer_id');
            $table->foreignId('user_id');
            $table->foreignId('order_id');
            $table->string('coupon_code_snapshot', 100)->nullable();
            $table->foreignId('status_id');
            $table->dateTime('redeemed_at');
            $table->dateTime('released_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['offer_id', 'order_id'], 'unique_offer_redemptions_292e167d8d');
            $table->index(['offer_id', 'user_id', 'status_id'], 'index_offer_redemptions_0525a2e45e');
            $table->foreign('offer_id', 'fk_offer_redemptions_352adab075')->references('id')->on('offers')->restrictOnDelete();
            $table->foreign('user_id', 'fk_offer_redemptions_19898e9e6f')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('order_id', 'fk_offer_redemptions_54f7baba02')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('status_id', 'fk_offer_redemptions_8abdd80bde')->references('id')->on('statuses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_redemptions');
    }
};
