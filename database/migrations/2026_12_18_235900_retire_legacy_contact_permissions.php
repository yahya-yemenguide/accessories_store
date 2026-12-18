<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve legacy assignments and support history. Retire access only.
        DB::table('permissions')->whereIn('code',['support.view','support.reply','support.manage'])
            ->where('is_active',true)->update(['is_active'=>false,'updated_at'=>now()]);
    }

    public function down(): void
    {
        // Deliberately do not re-enable retired rights when rolling back.
    }
};
