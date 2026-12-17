<?php
namespace App\Services\Admin\System;

use App\Models\User;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\{Crypt,DB,Storage};
use Illuminate\Support\Str;
use RuntimeException;

/** Encrypted logical database snapshot. Never serves raw SQL or configuration secrets. */
final class BackupService
{
    public function __construct(private SalesRules $rules){}
    private function tables():array
    {
        $skip=['migrations','cache','cache_locks','sessions','jobs','job_batches','failed_jobs','password_reset_tokens','verification_codes','backups'];
        return collect(DB::getSchemaBuilder()->getTables())->pluck('name')->filter(fn($name)=>!in_array($name,$skip,true)&&preg_match('/^[a-zA-Z0-9_]+$/D',$name))->sort()->values()->all();
    }
    public function create(string $name,?User $actor=null,string $type='manual'):object
    {
        $contents=DB::transaction(function(){
            $data=[];$bytes=0;
            foreach($this->tables() as $t){
                $cols=DB::getSchemaBuilder()->getColumnListing($t);$rows=[];
                foreach(DB::table($t)->cursor() as $row){$r=(array)$row;$bytes+=strlen(json_encode($r,JSON_THROW_ON_ERROR));if($bytes>30*1024*1024)throw new RuntimeException('حجم القاعدة أكبر من حد النسخ عبر التطبيق؛ استخدمي نسخة MySQL من الاستضافة.');$rows[]=$r;}
                $data[$t]=['columns'=>$cols,'rows'=>$rows];
            }
            return json_encode(['format'=>'dar-db-1','database'=>DB::connection()->getDatabaseName(),'created_at'=>now()->toISOString(),'data'=>$data],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        });
        $encrypted=Crypt::encryptString($contents);$path='dar-backups/'.Str::uuid().'.darbackup';$disk=Storage::disk('local');
        if(!$disk->put($path,$encrypted))throw new RuntimeException('تعذر حفظ النسخة.');
        try{$id=DB::table('backups')->insertGetId(['backup_name'=>$name,'backup_type'=>$type,'storage_disk'=>'local','file_path'=>$path,'file_size'=>strlen($encrypted),'checksum'=>hash('sha256',$encrypted),'status_id'=>$this->rules->id('backups','completed'),'created_by'=>$actor?->id,'started_at'=>now(),'completed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);}
        catch(\Throwable $e){$disk->delete($path);throw $e;}
        return DB::table('backups')->where('id',$id)->first();
    }
    public function archive(int $id):object
    {
        $b=DB::table('backups')->where('id',$id)->where('status_id',$this->rules->id('backups','completed'))->first();
        abort_unless($b&&$b->storage_disk==='local'&&preg_match('~^dar-backups/[a-f0-9-]+\.darbackup$~D',$b->file_path)&&Storage::disk('local')->exists($b->file_path),404);
        return $b;
    }
    public function restore(string $file):void
    {
        if(!is_file($file)||filesize($file)>100*1024*1024)throw new RuntimeException('ملف النسخة غير صالح.');
        $data=json_decode(Crypt::decryptString(file_get_contents($file)),true,512,JSON_THROW_ON_ERROR);
        if(($data['format']??null)!=='dar-db-1'||($data['database']??null)!==DB::connection()->getDatabaseName())throw new RuntimeException('النسخة ليست من قاعدة البيانات نفسها.');
        $tables=$this->tables();$snapshot=$data['data']??null;
        if(!is_array($snapshot)||array_diff($tables,array_keys($snapshot))||array_diff(array_keys($snapshot),$tables))throw new RuntimeException('بنية قاعدة البيانات تختلف عن النسخة.');
        foreach($tables as $t){$columns=DB::getSchemaBuilder()->getColumnListing($t);$saved=$snapshot[$t]['columns']??[];if(array_diff($columns,$saved)||array_diff($saved,$columns)||!is_array($snapshot[$t]['rows']??null))throw new RuntimeException('الأعمدة لا تطابق النسخة: '.$t);}
        // Restore only in maintenance mode from trusted, authenticated encrypted archives.
        if(!app()->isDownForMaintenance())throw new RuntimeException('أوقفي الموقع أولًا باستخدام php artisan down.');
        $this->create('نسخة أمان قبل الاستعادة',null,'safety');
        DB::transaction(function()use($tables,$snapshot){
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            try{
                foreach($tables as $t)DB::table($t)->delete();
                foreach($tables as $t)foreach(array_chunk($snapshot[$t]['rows'],100) as $batch)DB::table($t)->insert($batch);
            }finally{DB::statement('SET FOREIGN_KEY_CHECKS=1');}
        });
        // Cached authentication sessions cannot be reused after restoring user state.
        if(DB::getSchemaBuilder()->hasTable('sessions'))DB::table('sessions')->delete();
        DB::table('users')->update(['remember_token'=>null]);
    }
}
