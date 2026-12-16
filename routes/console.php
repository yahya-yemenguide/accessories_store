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
        if (!DB::table('users')->exists()) $this->line('Empty users table: run php artisan db:seed --class=DarOwnerSeeder after setting DAR_OWNER credentials.');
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
        $configured=config('dar-owner.password');
        if (is_string($configured)&&$configured!=='') $this->line('Configured bootstrap password matches database: '.($matches($configured,$owner->password)?'YES':'NO'));
        $password=$this->secret('Enter the password you actually use (hidden; not stored)');
        $ok=$matches($password,$owner->password);
        unset($password,$configured);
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
