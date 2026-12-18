<?php
namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Admin\System\BackupService;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};

final class BackupController extends Controller
{
    public function __construct(private AccountManager $accounts,private BackupService $backup,private SalesRules $rules){}
    public function state(Request $r)
    {
        $this->accounts->require($r->user(),'backups.view');abort_unless($this->accounts->owner($r->user()),403,'هذه النسخ خاصة بالأدمن الأساسي.');
        $rows=DB::table('backups')->where('status_id',$this->rules->id('backups','completed'))->where('storage_disk','local')->orderByDesc('id')->limit(100)->get();
        return ['records'=>$rows->map(fn($b)=>['id'=>(string)$b->id,'name'=>$b->backup_name,'type'=>$b->backup_type,'date'=>$b->completed_at,'size'=>$b->file_size,'download'=>url('/admin/backup-live/'.$b->id.'/download'),'cloud'=>app(\App\Services\Admin\System\DriveBackup::class)->state($b)])->all(),'driveConfigured'=>app(\App\Services\Admin\System\DriveBackup::class)->configured(),'auto'=>['enabled'=>(bool)$this->rules->setting('backup.auto_enabled',false),'time'=>$this->rules->setting('backup.schedule','02:00')]];
    }
    public function create(Request $r)
    {
        $d=$r->validate(['name'=>'required|string|max:70']);
        $this->accounts->write($r,'backups.view','backups.create',function($actor)use($r,$d){abort_unless($this->accounts->owner($actor),403);$b=$this->backup->create($d['name'],$actor);$this->rules->audit($r,$actor,'backup.create','backups',$b->id,'إنشاء نسخة احتياطية');});
        return $this->state($r);
    }
    public function auto(Request $r)
    {
        $d=$r->validate(['enabled'=>'required|boolean','time'=>'required|date_format:H:i']);
        $this->accounts->write($r,'backups.view','backups.create',function($actor)use($d){abort_unless($this->accounts->owner($actor),403);$this->rules->put('backup.auto_enabled',$d['enabled'],$actor,'النسخ التلقائي','boolean');$this->rules->put('backup.schedule',$d['time'],$actor,'وقت النسخ','string');});
        return $this->state($r);
    }
    public function sync(Request $r,int $id)
    {
        $this->accounts->write($r,'backups.view','backups.create',function($actor)use($r,$id){
            abort_unless($this->accounts->owner($actor),403);
            try{app(\App\Services\Admin\System\DriveBackup::class)->sync($id);}
            catch(\RuntimeException $e){abort(422,$e->getMessage());}
            $this->rules->audit($r,$actor,'backup.drive','backups',$id,'مزامنة النسخة المشفرة مع Google Drive');
        });
        return $this->state($r);
    }
    public function download(Request $r,int $id)
    {
        $this->accounts->require($r->user(),'backups.view');abort_unless($this->accounts->owner($r->user())&&$this->accounts->permits($this->accounts->access->permissions($r->user()),'backups.create'),403);
        $b=$this->backup->archive($id);return Storage::disk('local')->download($b->file_path,'Dar-AlKurdi-'.$id.'.darbackup',['Cache-Control'=>'no-store']);
    }
    public function remove(Request $r,int $id)
    {
        $this->accounts->write($r,'backups.view','backups.create',function($actor)use($r,$id){abort_unless($this->accounts->owner($actor),403);$b=$this->backup->archive($id);DB::table('backups')->where('id',$id)->delete();Storage::disk('local')->delete($b->file_path);$this->rules->audit($r,$actor,'backup.delete','backups',$id,'حذف نسخة احتياطية');});
        return $this->state($r);
    }
}
