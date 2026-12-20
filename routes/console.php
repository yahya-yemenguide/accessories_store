<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;
use App\Services\Shared\Auth\AccountAccess;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// CLI only. Never exposes hashes, configured secrets, or a public password-reset route.
Artisan::command('dar:owner-check {--reset-password : Explicitly reset the existing owner password}', function () {
    $access=app(AccountAccess::class);
    $this->line('Database: '.DB::connection()->getDatabaseName());
    $this->line('Session driver: '.config('session.driver'));
    $this->line('Session cookie: '.config('session.cookie'));
    $this->line('Session lifetime: '.config('session.lifetime').' minutes');
    $this->line('Mail transport: '.config('mail.default'));
    $role=DB::table('roles')->where('code','owner')->value('id');
    if (!$role) { $this->error('Owner role missing. No changes made.'); return 1; }
    $owners=User::query()->where('account_type','admin')->where('role_id',$role)->get();
    if ($owners->count()!==1) {
        $this->error('Expected exactly one existing owner; found '.$owners->count().'. No changes made.');
        if (!$owners->count()) $this->line('For an uninitialized installation, use the protected browser setup. Existing accounts are never recreated automatically.');
        return 1;
    }
    $owner=$owners->first();
    $this->line('Owner username: '.($owner->username??'(none)'));
    $this->line('Owner email: '.$owner->email);
    $active=$access->active($owner);
    $this->line('Account and role active: '.($active?'YES':'NO'));
    $this->line('Email verified: '.($owner->email_verified_at?'YES':'NO'));
    $this->line('First password change required: '.($owner->must_change_password?'YES':'NO'));
    $matches=static function ($password,$hash): bool {
        if (!is_string($password)||$password===''||strlen($password)>72) return false;
        try { return Hash::check($password,$hash); } catch (\RuntimeException) { return false; }
    };
    if (!$this->option('reset-password')) {
        $password=$this->secret('Enter the password you actually use (hidden; not stored)');
        $ok=$matches($password,$owner->password);
        unset($password);
        if ($ok) $this->info('PASSWORD MATCH: YES'); else $this->warn('PASSWORD MATCH: NO');
        return $ok&&$active?0:1;
    }
    if (!$active) { $this->error('Owner or role inactive; no automatic activation or password reset.'); return 1; }
    if (!$this->confirm('Reset only this owner password? Existing sessions will be invalidated; email OTP remains required.',false)) return 0;
    $password=$this->secret('New password (12 to 72 bytes, hidden)');
    $confirmation=$this->secret('Repeat new password (hidden)');
    if (!is_string($password)||strlen($password)>72||mb_strlen($password)<12||$password!==$confirmation) {
        $this->error('Invalid or mismatched password. No changes made.'); return 1;
    }
    $fingerprint=$access->fingerprint($owner);
    DB::transaction(function()use($owner,$role,$password,$access,$fingerprint){
        $locked=User::query()->lockForUpdate()->findOrFail($owner->id);
        if ($locked->account_type!=='admin'||(int)$locked->role_id!==(int)$role||!$access->active($locked)||!hash_equals($fingerprint,$access->fingerprint($locked))) throw new \RuntimeException('Owner changed; no reset performed.');
        $locked->password=Hash::make($password);
        $locked->must_change_password=true;
        $locked->setRememberToken(Str::random(60));
        $locked->save();
        DB::table('verification_codes')->where('user_id',$locked->id)->whereNull('consumed_at')->update(['consumed_at'=>now(),'updated_at'=>now()]);
    });
    unset($password,$confirmation);
    $this->info('Owner password reset. Sign in with the new temporary password, complete email OTP, then choose a permanent password.');
    return 0;
})->purpose('Diagnose the existing owner account or explicitly reset its password');

// Local/hosting CLI only: encrypted DB snapshots. Restore requires maintenance mode.
Artisan::command('dar:backup-check', function(){
    $m=\App\Services\Admin\System\BackupLimits::MIB;
    $this->line('Configured payload MiB: '.(int)(\App\Services\Admin\System\BackupLimits::configuredBytes()/$m));
    $this->line('Effective payload MiB: '.(int)(\App\Services\Admin\System\BackupLimits::effectiveBytes()/$m));
    $this->line('PHP memory_limit: '.ini_get('memory_limit'));
    return 0;
});
Artisan::command('dar:backup-create {name?}', function(){
    try {
        $row=app(\App\Services\Admin\System\BackupService::class)->create($this->argument('name')?:'نسخة يدوية');
        $this->info('Backup saved: '.\Illuminate\Support\Facades\Storage::disk('local')->path($row->file_path));return 0;
    } catch(\App\Services\Admin\System\BackupException $e){$this->error($e->getMessage());return 1;}
});
Artisan::command('dar:backup-restore {file}', function(){
    if(!app()->isDownForMaintenance()){$this->error('Run php artisan down first.');return 1;}
    if(!$this->confirm('Replace database contents using this verified backup? A safety snapshot will be created first.',false))return 0;
    app(\App\Services\Admin\System\BackupService::class)->restore($this->argument('file'));
    $this->info('Restored. Verify access and data before running php artisan up.');return 0;
});
Artisan::command('dar:backup-auto', function(){
    $rules=app(\App\Services\Shared\Sales\SalesRules::class);
    $health=app(\App\Services\Admin\System\BackupHealth::class);$health->heartbeat();
    if(!$rules->setting('backup.auto_enabled',false))return 0;
    if(now('Asia/Aden')->format('H:i')<$rules->setting('backup.schedule','02:00'))return 0;
    $start=now('Asia/Aden')->startOfDay()->setTimezone(config('app.timezone'));
    if(DB::table('backups')->where('backup_type','auto')->where('started_at','>=',$start)->where('status_id',$rules->id('backups','completed'))->exists())return 0;
    // Retry a failed scheduled backup at most once per hour.
    if($health->attemptedRecently())return 0;
    $health->start();
    try{
        app(\App\Services\Admin\System\BackupService::class)->create('نسخة تلقائية '.now('Asia/Aden')->format('Y-m-d'),null,'auto');
        $health->success();return 0;
    }catch(\Throwable $e){
        report($e);$health->failure($e);$this->error('Automatic backup failed. Check the protected backup status.');return 1;
    }
});
\Illuminate\Support\Facades\Schedule::command('dar:backup-auto')->everyMinute()->withoutOverlapping(60);

Artisan::command('dar:orders-expire', function(){
    $n=app(\App\Services\Shared\Sales\OrderMaintenance::class)->expire();
    $this->info('Expired orders without confirmed or pending payments cancelled: '.$n);return 0;
});
\Illuminate\Support\Facades\Schedule::command('dar:orders-expire')->everyFiveMinutes()->withoutOverlapping(15);

// Integrations are disabled or inert until the owner configures them.
Artisan::command('dar:rates-sync', function(){
    try { app(\App\Services\Admin\System\ExchangeRates::class)->refresh(true); return 0; }
    catch (\RuntimeException $e) { $this->error($e->getMessage()); return 1; }
});
Artisan::command('dar:marketing-notify', function(){
    $n=app(\App\Services\Shared\Marketing\MarketingNotifications::class)->run();
    $this->info('Notifications created: '.$n); return 0;
});
Artisan::command('dar:backup-drive {id?}', function(){
    $drive=app(\App\Services\Admin\System\DriveBackup::class);
    if (!$drive->configured()) { if($this->argument('id')){$this->error('Google Drive is not configured.');return 1;}return 0; }
    $q=DB::table('backups')->where('storage_disk','local')->where('status_id',app(\App\Services\Shared\Sales\SalesRules::class)->id('backups','completed'));
    if ($id=$this->argument('id')) $q->where('id',(int)$id); else $q->where('backup_type','auto');
    $row=$q->orderByDesc('id')->first();
    if (!$row) { if($id){$this->error('Backup not found.');return 1;}return 0; }
    if (!$id && !empty($drive->state($row)['syncedAt'])) return 0;
    try { $drive->sync((int)$row->id); $this->info('Encrypted backup synchronized.'); return 0; }
    catch (\RuntimeException $e) { $this->error($e->getMessage()); return 1; }
});
\Illuminate\Support\Facades\Schedule::command('dar:rates-sync')->hourly()->withoutOverlapping(10);
\Illuminate\Support\Facades\Schedule::command('dar:marketing-notify')->everyFiveMinutes()->withoutOverlapping(15);
\Illuminate\Support\Facades\Schedule::command('dar:backup-drive')->everyFiveMinutes()->withoutOverlapping(10);
