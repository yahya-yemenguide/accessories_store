<?php
namespace Tests\Feature\Auth;

use App\Mail\Admin\Auth\LoginVerification;
use App\Models\User;
use App\Services\Shared\Auth\AccountAccess;
use Illuminate\Support\Facades\{DB,Hash,Mail,Schema};
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class DarUnifiedLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Never touch the developer's MySQL database. This suite deliberately builds
        // only the tables needed for auth on a separate SQLite in-memory connection.
        config(['database.default'=>'dar_auth_test','database.connections.dar_auth_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true], 'cache.default'=>'array','session.driver'=>'array','mail.default'=>'smtp','app.key'=>'base64:'.base64_encode(str_repeat('t',32))]);
        DB::purge('dar_auth_test');
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        Schema::create('status_groups',function(Blueprint $t){$t->id();$t->string('code');$t->boolean('is_active');});
        Schema::create('statuses',function(Blueprint $t){$t->id();$t->unsignedBigInteger('group_id');$t->string('code');$t->string('behavior_key');$t->boolean('is_active');});
        Schema::create('roles',function(Blueprint $t){$t->id();$t->string('code');$t->unsignedBigInteger('status_id');});
        Schema::create('permissions',function(Blueprint $t){$t->id();$t->string('code');$t->boolean('is_active');});
        Schema::create('role_permissions',function(Blueprint $t){$t->id();$t->unsignedBigInteger('role_id');$t->unsignedBigInteger('permission_id');});
        Schema::create('users',function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('username')->nullable()->unique();$t->string('password');$t->string('account_type')->default('customer');$t->unsignedBigInteger('role_id')->nullable();$t->unsignedBigInteger('status_id');$t->boolean('must_change_password')->default(false);$t->timestamp('email_verified_at')->nullable();$t->timestamp('last_login_at')->nullable();$t->rememberToken();$t->timestamps();$t->softDeletes();});
        Schema::create('verification_codes',function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');$t->string('purpose');$t->string('destination');$t->string('code_hash');$t->integer('attempts');$t->integer('max_attempts');$t->dateTime('expires_at');$t->dateTime('consumed_at')->nullable();$t->timestamps();});
        Schema::create('audit_logs',function(Blueprint $t){$t->id();$t->unsignedBigInteger('actor_id')->nullable();$t->string('action_code');$t->string('entity_type');$t->unsignedBigInteger('entity_id')->nullable();$t->text('description');$t->string('result');$t->string('ip_address')->nullable();$t->text('user_agent')->nullable();$t->dateTime('created_at');});
        DB::table('status_groups')->insert([['id'=>1,'code'=>'accounts','is_active'=>true],['id'=>2,'code'=>'roles','is_active'=>true]]);
        DB::table('statuses')->insert([['id'=>1,'group_id'=>1,'code'=>'active','behavior_key'=>'active','is_active'=>true],['id'=>2,'group_id'=>1,'code'=>'suspended','behavior_key'=>'suspended','is_active'=>true],['id'=>3,'group_id'=>2,'code'=>'active','behavior_key'=>'active','is_active'=>true]]);
        DB::table('roles')->insert(['id'=>1,'code'=>'owner','status_id'=>3]);
        DB::table('permissions')->insert(['id'=>1,'code'=>'dashboard.view','is_active'=>true]);
        DB::table('role_permissions')->insert(['role_id'=>1,'permission_id'=>1]);
        Mail::fake();
    }
    private function account(bool $staff=false,bool $force=false): User
    {
        $u=new User();$u->name='Test';$u->email=$staff?'owner@example.test':'customer@example.test';$u->username=$staff?'owner':'customer';$u->password=Hash::make('Testing-only-2026!');$u->account_type=$staff?'admin':'customer';$u->role_id=$staff?1:null;$u->status_id=1;$u->must_change_password=$force;$u->email_verified_at=$staff?null:now();$u->save();return $u;
    }
    public function test_guest_cannot_open_private_routes(): void
    {
        $this->get(route('admin.preview',['section'=>'dashboard']))->assertRedirect(route('front.account'));
        $this->get(route('front.customer.panel'))->assertRedirect(route('front.account'));
    }
    public function test_customer_login_and_logout(): void
    {
        $u=$this->account();
        $this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>'wrong'])->assertUnprocessable();$this->assertGuest();
        $this->postJson(route('auth.login'),['identifier'=>'customer','password'=>'Testing-only-2026!'])->assertOk()->assertJsonPath('stage','done')->assertJsonPath('redirect',route('front.customer.panel',['section'=>'profile']));
        $this->assertAuthenticatedAs($u);$this->assertNotNull($u->fresh()->last_login_at);
        $this->get(route('admin.preview',['section'=>'dashboard']))->assertForbidden();
        $this->postJson(route('auth.logout'))->assertOk();$this->assertGuest();
    }
    public function test_suspended_account_and_attempt_limit(): void
    {
        $u=$this->account();$u->status_id=2;$u->save();
        $this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>'Testing-only-2026!'])->assertForbidden();$this->assertGuest();
        for($i=0;$i<4;$i++)$this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>'wrong'])->assertUnprocessable();
        $this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>'wrong'])->assertStatus(429);
    }
    public function test_staff_requires_otp_and_first_password_change(): void
    {
        $u=$this->account(true,true);
        $this->postJson(route('auth.login'),['identifier'=>'owner','password'=>'Testing-only-2026!'])->assertOk()->assertJsonPath('stage','login-verify');$this->assertGuest();
        $this->get(route('admin.preview',['section'=>'dashboard']))->assertRedirect(route('front.account'));
        $this->postJson(route('auth.resend'))->assertStatus(429);
        $code=null;Mail::assertSent(LoginVerification::class,function($mail)use(&$code){$property=new \ReflectionProperty($mail,'otp');$code=$property->getValue($mail);return true;});
        $row=DB::table('verification_codes')->first();$this->assertNotSame($code,$row->code_hash);
        $wrong=$code==='111111'?'222222':'111111';
        $this->postJson(route('auth.verify'),['code'=>$wrong])->assertUnprocessable();
        $this->assertSame(1,(int)DB::table('verification_codes')->value('attempts'));
        $this->postJson(route('auth.verify'),['code'=>$code])->assertOk()->assertJsonPath('stage','force-password');$this->assertGuest();
        $this->postJson(route('auth.verify'),['code'=>$code])->assertUnprocessable();
        $this->postJson(route('auth.front.force-password'),['password'=>'New-testing-only-2026!','password_confirmation'=>'New-testing-only-2026!'])->assertForbidden();
        $this->assertGuest();
        $this->postJson(route('auth.force-password'),['password'=>'New-testing-only-2026!','password_confirmation'=>'New-testing-only-2026!'])->assertOk()->assertJsonPath('stage','done');
        $this->assertAuthenticatedAs($u);$this->assertFalse($u->fresh()->must_change_password);$this->assertTrue(Hash::check('New-testing-only-2026!',$u->fresh()->password));
        $this->assertNotNull(DB::table('verification_codes')->value('consumed_at'));
        $this->assertTrue(app(AccountAccess::class)->section($u->fresh(),'dashboard'));
        $this->get(route('admin.preview',['section'=>'store']))->assertForbidden();
    }
    public function test_existing_session_invalidated_on_suspension(): void
    {
        $u=$this->account();$this->postJson(route('auth.login'),['identifier'=>'customer','password'=>'Testing-only-2026!'])->assertOk();
        $u->status_id=2;$u->save();app('auth')->forgetGuards();
        $this->get(route('front.customer.panel'))->assertRedirect(route('front.account'));$this->assertGuest();
    }
    public function test_customer_first_password_is_not_admin_verification(): void
    {
        $u=$this->account(false,true);
        $this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>'Testing-only-2026!'])->assertOk()->assertJsonPath('stage','force-password')->assertJsonPath('area','front');
        $this->assertGuest();
        $data=['password'=>'New-testing-only-2026!','password_confirmation'=>'New-testing-only-2026!'];
        $this->postJson(route('auth.force-password'),$data)->assertForbidden();
        $this->assertGuest();
        $this->postJson(route('auth.front.force-password'),$data)->assertOk()->assertJsonPath('stage','done');
        $this->assertAuthenticatedAs($u);
        Mail::assertNothingSent();
    }
}
