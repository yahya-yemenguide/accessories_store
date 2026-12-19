<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};

return new class extends Migration {
    public function up(): void
    {
        foreach(['last_delivered_message_id','last_confirmed_read_message_id'] as $column) {
            if(Schema::hasColumn('conversation_participants',$column))continue;
            Schema::table('conversation_participants',fn(Blueprint $table)=>$table->unsignedBigInteger($column)->nullable());
            DB::table('conversation_participants')->whereNotNull('last_read_message_id')->whereNull($column)
                ->update([$column=>DB::raw('last_read_message_id')]);
        }
        if(!Schema::hasTable('chat_presence')){
            Schema::create('chat_presence',function(Blueprint $table){
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->timestamp('last_seen_at')->index();
                $table->foreignId('typing_conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
                $table->timestamp('typing_until')->nullable();
            });
        }
    }

    // This is a repair of columns owned by earlier migrations; do not remove
    // any messages, receipt cursors or presence records when rolling it back.
    public function down(): void {}
};
