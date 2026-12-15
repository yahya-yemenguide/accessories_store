<?php
namespace App\Console\Commands;
use App\Models\User;
use App\Services\Shared\Auth\AccountAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Hash,Validator};
use Illuminate\Support\Str;

class CreateDarOwner extends Command
{
    protected $signature='dar:create-owner';
    protected $description='Create the first owner without replacing any account';
    public function handle(AccountAccess $access): int
    {
        $name=trim((string)$this->ask('Owner name'));
        $email=Str::lower(trim((string)$this->ask('Owner email (must receive OTP)')));
        $username=Str::lower(trim((string)$this->ask('Owner username','owner')));
        $password=(string)$this->secret('Temporary password (12+ characters)',false);
        $confirm=(string)$this->secret('Repeat temporary password',false);
        if(Validator::make(compact('name','email','username','password'),['name'=>'required|string|max:255','email'=>'required|email|max:255','username'=>'required|alpha_dash:ascii|max:100','password'=>'required|string|min:12|max:72'])->fails()||strlen($password)>72||$password!==$confirm) { $this->error('Invalid data or passwords do not match.');return self::FAILURE; }
        $ok=DB::transaction(function()use($access,$name,$email,$username,$password){
            $role=DB::table('roles')->where('code','owner')->lockForUpdate()->first();
            $status=$access->statusId('accounts','active');$roleStatus=$access->statusId('roles','active');
            if(!$role||!$roleStatus||(int)$role->status_id!==$roleStatus||!$status||DB::table('users')->where('role_id',$role->id)->exists()||DB::table('users')->where('email',$email)->orWhere('username',$username)->exists())return false;
            $u=new User();$u->name=$name;$u->email=$email;$u->username=$username;$u->password=Hash::make($password);$u->account_type='admin';$u->role_id=$role->id;$u->status_id=$status;$u->must_change_password=true;$u->save();return true;
        });
        if(!$ok){$this->error('Owner already exists, duplicate identifier or reference data missing. No account modified.');return self::FAILURE;}
        $this->info('Owner created. Sign in with the temporary password, confirm email OTP and set a new password.');return self::SUCCESS;
    }
}
