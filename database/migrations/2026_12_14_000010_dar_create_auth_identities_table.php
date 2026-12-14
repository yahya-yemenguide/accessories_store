<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_identities', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('user_id');
            $table->string('provider', 40);
            $table->string('provider_user_id', 191);
            $table->string('provider_email', 255)->nullable();
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['provider', 'provider_user_id'], 'unique_auth_identities_1731a1747d');
            $table->unique(['user_id', 'provider'], 'unique_auth_identities_0eb435ca1c');
            $table->foreign('user_id', 'fk_auth_identities_0685c6dee9')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_identities');
    }
};
