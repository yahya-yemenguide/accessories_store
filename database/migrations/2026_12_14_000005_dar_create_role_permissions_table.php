<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->foreignId('role_id');
            $table->foreignId('permission_id');
            $table->foreignId('granted_by')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique(['role_id', 'permission_id'], 'unique_role_permissions_e926645df2');
            $table->foreign('role_id', 'fk_role_permissions_280bb7d359')->references('id')->on('roles')->cascadeOnDelete();
            $table->foreign('permission_id', 'fk_role_permissions_eb9874f716')->references('id')->on('permissions')->cascadeOnDelete();
            $table->foreign('granted_by', 'fk_role_permissions_2a17979635')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
