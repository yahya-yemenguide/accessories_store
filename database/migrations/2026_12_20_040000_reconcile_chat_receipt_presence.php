<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};

return new class extends Migration {
    public function up(): void
    {
        // Repair partially applied older updates without dropping conversation data.
        foreach (['last_delivered_message_id','last_confirmed_read_message_id'] as $column) {
            if (!Schema::hasColumn('conversation_participants',$column)) {
                Schema::table('conversation_participants',fn(Blueprint $table)=>$table->unsignedBigInteger($column)->nullable());
            }
            // An existing read acknowledgement is evidence; never manufacture a receipt.
            DB::table('conversation_participants')->whereNotNull('last_read_message_id')->whereNull($column)
                ->update([$column=>DB::raw('last_read_message_id')]);
        }
        if (!Schema::hasTable('chat_presence')) {
            Schema::create('chat_presence',function(Blueprint $table){
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->timestamp('last_seen_at')->index();
                $table->foreignId('typing_conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
                $table->timestamp('typing_until')->nullable();
            });
        }
    }
    public function down(): void {} // Repair migration: retain all historical receipts.
};
