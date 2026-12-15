<?php
namespace App\Console\Commands;
use App\Models\User;
use App\Services\Shared\Auth\AccountAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Hash,Validator};
use Illuminate\Support\Str;

class CreateDarTestCustomer extends Command
{
    protected $signature='dar:create-test-customer';
    protected $description='Create an isolated local test customer before registration is implemented';
    public function handle(AccountAccess $access): int
    {
        if(!app()->environment('local')){$this->error('Local environment only.');return self::FAILURE;}
        $email=Str::lower(trim((string)$this->ask('Test email','customer@example.test')));
        $password=(string)$this->secret('Test password (12+ characters)',false);
        if(Validator::make(compact('email','password'),['email'=>'required|email|max:255','password'=>'required|string|min:12|max:72'])->fails()||strlen($password)>72||!str_ends_with($email,'.test')){$this->error('Use a reserved .test email and a password of 12+ characters.');return self::FAILURE;}
        $status=$access->statusId('accounts','active');
        if(!$status||DB::table('users')->where('email',$email)->exists()){$this->error('Duplicate email or missing status.');return self::FAILURE;}
        $u=new User();$u->name='عميل تجريبي محلي';$u->email=$email;$u->password=Hash::make($password);$u->account_type='customer';$u->status_id=$status;$u->role_id=null;$u->email_verified_at=now();$u->save();
        $this->info('Local test customer created. No email sent.');return self::SUCCESS;
    }
}
