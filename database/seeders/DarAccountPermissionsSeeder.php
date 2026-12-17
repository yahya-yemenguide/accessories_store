<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DarAccountPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $owner=DB::table('roles')->where('code','owner')->lockForUpdate()->first();
            if(!$owner)throw new \RuntimeException('Run foundation setup first.');
            foreach ([
                'employees.create'=>'إضافة الموظفين','employees.edit'=>'تعديل الموظفين وأدوارهم',
                'employees.status'=>'تنشيط وإيقاف الموظفين','customers.addresses'=>'عرض عناوين العميلات',
                'customers.orders'=>'عرض طلبات العميلات','customers.status'=>'تنشيط وإيقاف العميلات',
            ] as $code=>$name) {
                $module=explode('.',$code)[0];
                $id=DB::table('permissions')->where('code',$code)->value('id');
                if(!$id)$id=DB::table('permissions')->insertGetId(['code'=>$code,'name'=>$name,'module'=>$module,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
                DB::table('role_permissions')->insertOrIgnore(['role_id'=>$owner->id,'permission_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);
            }
        });
    }
}
