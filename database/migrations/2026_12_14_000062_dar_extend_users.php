<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 100)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('phone_alt', 40)->nullable();
            $table->string('avatar', 500)->nullable();
            $table->string('account_type', 30)->default('customer');
            $table->foreignId('role_id')->nullable();
            $table->foreignId('status_id')->nullable();
            $table->text('suspension_reason')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->dateTime('last_login_at')->nullable();
            $table->string('employee_number', 80)->nullable();
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->date('hire_date')->nullable();
            $table->text('employee_notes')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->unique(['username'], 'unique_users_535ffacac1');
            $table->unique(['employee_number'], 'unique_users_a65aaa8f5b');
            $table->index(['account_type', 'status_id'], 'index_users_639da1b91f');
            $table->foreign('role_id', 'fk_users_9cfeea7249')->references('id')->on('roles')->restrictOnDelete();
            $table->foreign('status_id', 'fk_users_83f4f087f7')->references('id')->on('statuses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('fk_users_9cfeea7249');
            $table->dropForeign('fk_users_83f4f087f7');
            $table->dropUnique('unique_users_535ffacac1');
            $table->dropUnique('unique_users_a65aaa8f5b');
            $table->dropIndex('index_users_639da1b91f');
            $table->dropColumn(['username', 'phone', 'phone_alt', 'avatar', 'account_type', 'role_id', 'status_id', 'suspension_reason', 'must_change_password', 'last_login_at', 'employee_number', 'first_name', 'last_name', 'hire_date', 'employee_notes', 'deleted_at']);
        });
    }
};
