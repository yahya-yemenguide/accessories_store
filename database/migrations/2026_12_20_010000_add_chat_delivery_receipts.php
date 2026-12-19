<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('conversation_participants', function (Blueprint $table) {
            $table->unsignedBigInteger('last_delivered_message_id')->nullable();
            $table->unsignedBigInteger('last_confirmed_read_message_id')->nullable();
        });
        // Retain the historical read state already displayed by the previous system.
        DB::table('conversation_participants')->whereNotNull('last_read_message_id')->update([
            'last_delivered_message_id'=>DB::raw('last_read_message_id'),
            'last_confirmed_read_message_id'=>DB::raw('last_read_message_id'),
        ]);
    }

    public function down(): void
    {
        Schema::table('conversation_participants', function (Blueprint $table) {
            $table->dropColumn(['last_delivered_message_id','last_confirmed_read_message_id']);
        });
    }
};
