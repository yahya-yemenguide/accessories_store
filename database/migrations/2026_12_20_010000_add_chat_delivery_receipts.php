<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Idempotent if deployment was interrupted between individual ALTER statements.
        $delivered = !Schema::hasColumn('conversation_participants','last_delivered_message_id');
        $confirmed = !Schema::hasColumn('conversation_participants','last_confirmed_read_message_id');
        if($delivered || $confirmed) {
            Schema::table('conversation_participants', function (Blueprint $table) use ($delivered,$confirmed) {
                if($delivered)$table->unsignedBigInteger('last_delivered_message_id')->nullable();
                if($confirmed)$table->unsignedBigInteger('last_confirmed_read_message_id')->nullable();
            });
        }
        // Old read cursors remain intact. Only initialize missing new values.
        // Never overwrite receipts already acknowledged by newer clients.
        foreach(['last_delivered_message_id','last_confirmed_read_message_id'] as $column){
            DB::table('conversation_participants')->whereNotNull('last_read_message_id')->whereNull($column)
                ->update([$column=>DB::raw('last_read_message_id')]);
        }
    }

    public function down(): void
    {
        $columns=array_values(array_filter(['last_delivered_message_id','last_confirmed_read_message_id'],fn($column)=>Schema::hasColumn('conversation_participants',$column)));
        if($columns)Schema::table('conversation_participants',fn(Blueprint $table)=>$table->dropColumn($columns));
    }
};

