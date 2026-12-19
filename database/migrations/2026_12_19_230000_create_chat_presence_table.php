<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if(Schema::hasTable('chat_presence'))return;
        Schema::create('chat_presence', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_seen_at')->index();
            $table->foreignId('typing_conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->timestamp('typing_until')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('chat_presence'); }
};

