<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->id();
            $table->string('backup_name', 255);
            $table->string('backup_type', 40);
            $table->string('storage_disk', 80);
            $table->string('file_path', 500)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->foreignId('status_id');
            $table->foreignId('created_by')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('last_restored_at')->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->index(['status_id', 'started_at'], 'index_backups_7912a56fba');
            $table->foreign('status_id', 'fk_backups_e869342640')->references('id')->on('statuses')->restrictOnDelete();
            $table->foreign('created_by', 'fk_backups_f9e1eed6bd')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
    }
};
