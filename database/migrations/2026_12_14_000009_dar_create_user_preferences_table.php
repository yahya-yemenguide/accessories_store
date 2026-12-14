<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('user_id');
            $table->string('theme', 20)->default('system');
            $table->string('language', 10)->default('ar');
            $table->string('currency_code', 3)->default('YER');
            $table->string('exchange_market', 20)->default('north');
            $table->string('digits_format', 20)->default('arabic');
            $table->json('notification_preferences')->nullable();
            $table->json('interface_preferences')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['user_id'], 'unique_user_preferences_a891a6ed14');
            $table->foreign('user_id', 'fk_user_preferences_a891a6ed14')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
