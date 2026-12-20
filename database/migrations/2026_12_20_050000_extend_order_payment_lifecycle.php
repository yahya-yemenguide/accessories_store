<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};

return new class extends Migration {
    public function up(): void {
        // Nullable additions deliberately leave all historical orders unchanged.
        if (!Schema::hasColumn('orders','payment_plan')) Schema::table('orders',fn(Blueprint $t)=>$t->json('payment_plan')->nullable());
        if (!Schema::hasColumn('orders','payment_due_at')) Schema::table('orders',fn(Blueprint $t)=>$t->dateTime('payment_due_at')->nullable()->index('orders_payment_due_idx'));
        if (!Schema::hasColumn('orders','delivery_cost_retained')) Schema::table('orders',fn(Blueprint $t)=>$t->decimal('delivery_cost_retained',18,2)->nullable());
        if (!Schema::hasColumn('payments','claimed_amount')) Schema::table('payments',fn(Blueprint $t)=>$t->decimal('claimed_amount',18,2)->nullable());
        foreach ([
            'order_payment'=>['partial'=>'مدفوع جزئيًا','retained'=>'رسوم توصيل محتجزة'],
            'orders'=>['delivery_failed'=>'تعذر التوصيل'],
        ] as $group=>$states) {
            // On a fresh install, the foundation seeder supplies these same codes.
            $gid=DB::table('status_groups')->where('code',$group)->value('id');
            if(!$gid)continue;
            foreach($states as $code=>$name) {
                if(DB::table('statuses')->where('group_id',$gid)->where('code',$code)->exists())continue;
                DB::table('statuses')->insert(['group_id'=>$gid,'code'=>$code,'name'=>$name,'behavior_key'=>$code,'color'=>'#B68B44','icon'=>'clock','sort_order'=>90,'is_initial'=>false,'is_final'=>false,'is_system'=>true,'is_visible_to_customer'=>true,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
            }
        }
    }
    public function down(): void {
        // Refuse destructive rollback once real payments/orders use this migration.
        if(DB::table('orders')->whereNotNull('payment_plan')->exists()||DB::table('payments')->whereNotNull('claimed_amount')->exists())
            throw new RuntimeException('Payment lifecycle data exists. Restore a verified backup instead of dropping fields.');
        Schema::table('orders',fn(Blueprint $t)=>$t->dropIndex('orders_payment_due_idx'));
        Schema::table('orders',fn(Blueprint $t)=>$t->dropColumn(['payment_plan','payment_due_at','delivery_cost_retained']));
        Schema::table('payments',fn(Blueprint $t)=>$t->dropColumn('claimed_amount'));
        // Status codes are intentionally retained; histories may refer to them.
    }
};
