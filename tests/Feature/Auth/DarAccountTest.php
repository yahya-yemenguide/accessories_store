<?php

namespace Tests\Feature\Auth;

use App\Mail\Admin\Auth\LoginVerification;
use App\Mail\Shared\Auth\AccountCode;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Hash,Mail,Schema};
use Tests\TestCase;

/** Isolated in-memory database; never runs migrations on the store. */
final class DarAccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'dar_account_test','database.connections.dar_account_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true], 'cache.default'=>'array','session.driver'=>'array','mail.default'=>'smtp','dar-owner.setup_key_hash'=>null,'app.key'=>'base64:'.base64_encode(str_repeat('t',32))]);
        DB::purge('dar_account_test');
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        Schema::create('store_settings',function(Blueprint $t){$t->id();$t->string('setting_group');$t->string('setting_key')->unique();$t->json('setting_value');$t->string('value_type');$t->string('label');$t->boolean('is_public')->default(false);$t->timestamps();});
        Schema::create('status_groups',function(Blueprint $t){$t->id();$t->string('code');$t->boolean('is_active');});
        Schema::create('statuses',function(Blueprint $t){$t->id();$t->unsignedBigInteger('group_id');$t->string('code');$t->string('behavior_key');$t->boolean('is_active');});
        Schema::create('roles',function(Blueprint $t){$t->id();$t->string('code');$t->unsignedBigInteger('status_id');});
        Schema::create('permissions',function(Blueprint $t){$t->id();$t->string('code');$t->boolean('is_active');});
        Schema::create('role_permissions',function(Blueprint $t){$t->id();$t->unsignedBigInteger('role_id');$t->unsignedBigInteger('permission_id');});
        Schema::create('users',function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('username')->nullable()->unique();$t->string('password');$t->string('account_type')->default('customer');$t->unsignedBigInteger('role_id')->nullable();$t->unsignedBigInteger('status_id');$t->boolean('must_change_password')->default(false);$t->timestamp('email_verified_at')->nullable();$t->timestamp('last_login_at')->nullable();$t->rememberToken();$t->timestamps();$t->softDeletes();});
        Schema::create('verification_codes',function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');$t->string('purpose');$t->string('destination');$t->string('code_hash');$t->integer('attempts');$t->integer('max_attempts');$t->dateTime('expires_at');$t->dateTime('consumed_at')->nullable();$t->timestamps();});
        Schema::create('auth_identities',function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');$t->string('provider');$t->string('provider_user_id');$t->string('provider_email')->nullable();$t->dateTime('last_used_at')->nullable();$t->timestamps();$t->unique(['provider','provider_user_id']);$t->unique(['user_id','provider']);});
        Schema::create('audit_logs',function(Blueprint $t){$t->id();$t->unsignedBigInteger('actor_id')->nullable();$t->string('action_code');$t->string('entity_type');$t->unsignedBigInteger('entity_id')->nullable();$t->text('description');$t->string('result');$t->string('ip_address')->nullable();$t->text('user_agent')->nullable();$t->dateTime('created_at');});
        DB::table('status_groups')->insert([['id'=>1,'code'=>'accounts','is_active'=>true],['id'=>2,'code'=>'roles','is_active'=>true]]);
        DB::table('statuses')->insert([['id'=>1,'group_id'=>1,'code'=>'active','behavior_key'=>'active','is_active'=>true],['id'=>2,'group_id'=>1,'code'=>'suspended','behavior_key'=>'suspended','is_active'=>true],['id'=>3,'group_id'=>2,'code'=>'active','behavior_key'=>'active','is_active'=>true],['id'=>4,'group_id'=>1,'code'=>'pending','behavior_key'=>'pending','is_active'=>true]]);
        DB::table('roles')->insert(['id'=>1,'code'=>'owner','status_id'=>3]);
        DB::table('permissions')->insert(['id'=>1,'code'=>'dashboard.view','is_active'=>true]);
        DB::table('role_permissions')->insert(['role_id'=>1,'permission_id'=>1]);
        Mail::fake();
    }
    private function account(bool $staff=false,bool $force=false,bool $verified=true): User
    {
        $u=new User();$u->name='Test';$u->email=$staff?'owner@example.test':'customer@example.test';$u->username=$staff?'admin':'customer';$u->password=Hash::make('Testing-only-2026!');$u->account_type=$staff?'admin':'customer';$u->role_id=$staff?1:null;$u->status_id=(!$staff&&!$verified)?4:1;$u->must_change_password=$force;$u->email_verified_at=$verified?now():null;$u->save();return $u;
    }
    private function code(string $type=AccountCode::class): string
    {
        $mail=Mail::sent($type)->last();$this->assertNotNull($mail);
        return (string)(new \ReflectionProperty($mail,'otp'))->getValue($mail);
    }
    public function test_registration_validates_fields_and_never_accepts_client_role(): void
    {
        $this->postJson(route('auth.register'),['name'=>'','email'=>'bad','password'=>'short','password_confirmation'=>'other'])->assertUnprocessable()->assertJsonValidationErrors(['name','email','password','password_confirmation']);
        $this->postJson(route('auth.register'),['name'=>'Test customer','email'=>'NEW@example.test','password'=>'Test-new-2026!','password_confirmation'=>'Test-new-2026!','role_id'=>1,'account_type'=>'admin'])->assertOk()->assertJsonPath('stage','verify');
        $this->assertGuest();$this->assertSame(0,User::count());
        $code=$this->code();$wrong=$code==='111111'?'222222':'111111';
        $this->postJson(route('auth.register.verify'),['code'=>$wrong])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson(route('auth.register.verify'),['code'=>$code])->assertOk()->assertJsonPath('stage','done');
        $u=User::query()->sole();$this->assertAuthenticatedAs($u);$this->assertSame('customer',$u->account_type);$this->assertNull($u->role_id);$this->assertSame('new@example.test',$u->email);$this->assertNotNull($u->email_verified_at);
        $this->postJson(route('auth.logout'))->assertOk();$this->assertGuest();
        $this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>'Test-new-2026!'])->assertOk()->assertJsonPath('stage','done');
    }
    public function test_login_errors_and_customer_role_separation(): void
    {
        $u=$this->account();$this->postJson(route('auth.login'),[])->assertUnprocessable()->assertJsonValidationErrors(['identifier','password']);
        $this->postJson(route('auth.login'),['identifier'=>'customer','password'=>'wrong'])->assertUnprocessable()->assertJsonStructure(['message'])->assertJsonMissingPath('errors');$this->assertGuest();
        $this->postJson(route('auth.login'),['identifier'=>'customer','password'=>'Testing-only-2026!'])->assertOk()->assertJsonPath('redirect',route('front.customer.panel',['section'=>'profile']));
        $this->assertAuthenticatedAs($u);$this->get(route('admin.preview',['section'=>'dashboard']))->assertForbidden();
    }
    public function test_owner_must_verify_email_then_change_password(): void
    {
        $u=$this->account(true,true,false);
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'Testing-only-2026!'])->assertOk()->assertJsonPath('stage','login-verify');$this->assertGuest();
        $this->get(route('admin.preview',['section'=>'dashboard']))->assertRedirect(route('front.account'));
        $this->postJson(route('auth.resend'))->assertStatus(429);
        $code=$this->code(LoginVerification::class);
        $this->assertNotSame($code,DB::table('verification_codes')->value('code_hash'));
        $this->postJson(route('auth.verify'),['code'=>$code])->assertOk()->assertJsonPath('stage','force-password');$this->assertGuest();
        $data=['password'=>'New-testing-2026!','password_confirmation'=>'New-testing-2026!'];
        $this->postJson(route('auth.front.force-password'),$data)->assertForbidden();
        $this->postJson(route('auth.force-password'),$data)->assertOk()->assertJsonPath('stage','done');
        $this->assertAuthenticatedAs($u);$this->assertTrue(Hash::check($data['password'],$u->fresh()->password));$this->assertFalse($u->fresh()->must_change_password);$this->assertNotNull($u->fresh()->email_verified_at);
    }
    public function test_admin_verifies_email_once_then_logs_in_with_password_from_another_browser(): void
    {
        $u=$this->account(true,false,false);
        $credentials=['identifier'=>'admin','password'=>'Testing-only-2026!'];
        $this->postJson(route('auth.login'),$credentials,['User-Agent'=>'First browser'])->assertOk()->assertJsonPath('stage','login-verify');
        $this->assertGuest();
        $this->postJson(route('auth.verify'),['code'=>$this->code(LoginVerification::class)])->assertOk()->assertJsonPath('stage','done');
        $this->assertAuthenticatedAs($u);
        $verified=DB::table('users')->where('id',$u->id)->value('email_verified_at');
        $this->assertNotNull($verified);
        $this->postJson(route('auth.logout'))->assertOk();
        $this->assertGuest();
        $this->postJson(route('auth.login'),$credentials,['User-Agent'=>'Different browser'])->assertOk()->assertJsonPath('stage','done');
        $this->assertAuthenticatedAs($u);
        $this->assertSame($verified,DB::table('users')->where('id',$u->id)->value('email_verified_at'));
        Mail::assertSent(LoginVerification::class,1);
        $this->assertSame(1,DB::table('verification_codes')->where('user_id',$u->id)->where('purpose','login')->count());
        $this->postJson(route('auth.logout'))->assertOk();
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'Incorrect-password'])->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_already_verified_admin_still_needs_valid_password_and_active_status(): void
    {
        $u=$this->account(true,false,true);
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'wrong'])->assertUnprocessable();
        $this->assertGuest();
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'Testing-only-2026!'])->assertOk()->assertJsonPath('stage','done');
        $this->assertAuthenticatedAs($u);
        $this->postJson(route('auth.logout'))->assertOk();
        $u->status_id=2;$u->save();
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'Testing-only-2026!'])->assertForbidden();
        $this->assertGuest();
        Mail::assertNothingSent();
    }

    public function test_verified_employee_still_requires_login_code(): void
    {
        DB::table('roles')->insert(['id'=>2,'code'=>'staff','status_id'=>3]);
        DB::table('role_permissions')->insert(['role_id'=>2,'permission_id'=>1]);
        $u=$this->account(true,false,true);$u->account_type='employee';$u->role_id=2;$u->save();
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'Testing-only-2026!'])->assertOk()->assertJsonPath('stage','login-verify');
        $this->assertGuest();
        Mail::assertSent(LoginVerification::class,1);
    }

    public function test_verified_admin_password_recovery_requires_its_separate_code(): void
    {
        $u=$this->account(true,false,true);
        $data=['password'=>'New-recovery-2026!','password_confirmation'=>'New-recovery-2026!'];
        $this->postJson(route('auth.recovery.reset'),$data)->assertUnprocessable();
        $this->postJson(route('auth.recovery.start'),['email'=>$u->email])->assertOk()->assertJsonPath('stage','reset-verify');
        $this->assertGuest();
        Mail::assertSent(AccountCode::class,1);
        $this->postJson(route('auth.recovery.verify'),['code'=>$this->code()])->assertOk()->assertJsonPath('stage','reset');
        $this->postJson(route('auth.recovery.reset'),$data)->assertOk()->assertJsonPath('stage','login');
        $this->assertGuest();
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>$data['password']])->assertOk()->assertJsonPath('stage','done');
        $this->assertAuthenticatedAs($u);
        Mail::assertNotSent(LoginVerification::class);
    }

    public function test_new_employee_must_verify_and_change_temporary_password_before_assigned_panel(): void
    {
        DB::table('roles')->insert(['id'=>2,'code'=>'employee_access','status_id'=>3]);
        DB::table('permissions')->insert(['id'=>2,'code'=>'employees.view','is_active'=>true]);
        DB::table('role_permissions')->insert(['role_id'=>2,'permission_id'=>2]);
        $u=$this->account(true,true,false);$u->account_type='employee';$u->role_id=2;$u->save();
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'Testing-only-2026!'])->assertOk()->assertJsonPath('stage','login-verify');
        $this->assertGuest();
        $this->getJson(route('admin.management.employees'))->assertUnauthorized();
        $this->postJson(route('auth.verify'),['code'=>$this->code(LoginVerification::class)])->assertOk()->assertJsonPath('stage','force-password');
        $this->assertGuest();
        $this->getJson(route('admin.management.employees'))->assertUnauthorized();
        $data=['password'=>'New-employee-2026!','password_confirmation'=>'New-employee-2026!'];
        $this->postJson(route('auth.force-password'),$data)->assertOk()->assertJsonPath('stage','done')->assertJsonPath('redirect',route('admin.preview',['section'=>'customers']));
        $this->assertAuthenticatedAs($u);
        $this->assertFalse($u->fresh()->must_change_password);
        $this->assertNotNull($u->fresh()->email_verified_at);
        $this->assertTrue(Hash::check($data['password'],$u->fresh()->password));
        $this->get(route('admin.preview',['section'=>'system']))->assertForbidden();
        $this->postJson(route('auth.logout'))->assertOk();
        $this->assertGuest();
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'Testing-only-2026!'])->assertUnprocessable();
        $this->assertGuest();
        $this->postJson(route('auth.login'),['identifier'=>'admin','password'=>$data['password']])->assertOk()->assertJsonPath('stage','login-verify');
        $this->postJson(route('auth.verify'),['code'=>$this->code(LoginVerification::class)])->assertOk()->assertJsonPath('stage','done');
        $this->assertAuthenticatedAs($u);
    }

    public function test_existing_pending_customer_can_activate_after_password_and_email_proof(): void
    {
        $u=$this->account(false,false,false);
        $this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>'Testing-only-2026!'])->assertOk()->assertJsonPath('stage','verify');$this->assertGuest();
        $this->postJson(route('auth.register.verify'),['code'=>$this->code()])->assertOk()->assertJsonPath('stage','done');$this->assertAuthenticatedAs($u);$this->assertSame(1,$u->fresh()->status_id);
    }
    public function test_password_reset_requires_code_and_does_not_auto_sign_in(): void
    {
        $u=$this->account();$data=['password'=>'Reset-test-2026!','password_confirmation'=>'Reset-test-2026!'];
        $this->postJson(route('auth.recovery.reset'),$data)->assertUnprocessable();
        $this->postJson(route('auth.recovery.start'),['email'=>$u->email])->assertOk()->assertJsonPath('stage','reset-verify');
        $this->postJson(route('auth.recovery.verify'),['code'=>$this->code()])->assertOk()->assertJsonPath('stage','reset');
        $this->postJson(route('auth.recovery.reset'),$data)->assertOk()->assertJsonPath('stage','login');$this->assertGuest();
        $this->assertTrue(Hash::check($data['password'],$u->fresh()->password));
        $this->postJson(route('auth.recovery.reset'),$data)->assertUnprocessable();
        $this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>$data['password']])->assertOk()->assertJsonPath('stage','done');
    }
    public function test_unknown_email_recovery_is_generic_and_suspended_account_is_rejected(): void
    {
        $this->postJson(route('auth.recovery.start'),['email'=>'missing@example.test'])->assertOk()->assertJsonPath('stage','reset-verify');Mail::assertNothingSent();
        $u=$this->account();$u->status_id=2;$u->save();
        $this->postJson(route('auth.login'),['identifier'=>$u->email,'password'=>'Testing-only-2026!'])->assertForbidden();$this->assertGuest();
    }
    public function test_google_cannot_be_finished_without_oauth_state(): void
    {
        $this->postJson(route('auth.google.finish'),['skip'=>true])->assertUnprocessable();
        $this->postJson(route('auth.google.link'),['password'=>'Testing-only-2026!'])->assertUnprocessable();$this->assertGuest();
    }
    public function test_session_snapshot_keeps_pending_flow_and_resend_after_expiry(): void
    {
        $data=['name'=>'Test customer','email'=>'resend@example.test','password'=>'Test-new-2026!','password_confirmation'=>'Test-new-2026!'];
        $first=$this->postJson(route('auth.register'),$data)->assertOk()->assertJsonPath('stage','verify')->json();
        $flow=$first['flow_id'];
        $this->assertNotEmpty($flow);
        $this->getJson(route('auth.session'))->assertOk()->assertJsonPath('stage','verify')->assertJsonPath('flow_id',$flow)->assertJsonStructure(['csrf_token']);
        $p=session('dar.account.pending');$p['expires']=time()-1;$p['resend_at']=time()-1;
        $this->withSession(['dar.account.pending'=>$p]);
        $this->postJson(route('auth.account.resend'),[],['X-DK-Flow'=>'wrong-flow'])->assertStatus(409);
        $this->postJson(route('auth.account.resend'),[],['X-DK-Flow'=>$flow])->assertOk()->assertJsonPath('stage','verify')->assertJsonPath('flow_id',$flow);
        $this->postJson(route('auth.register.verify'),['code'=>$this->code()],['X-DK-Flow'=>$flow])->assertOk()->assertJsonPath('stage','done');
    }

    public function test_expired_code_can_be_resent_without_restarting_and_old_code_is_consumed(): void
    {
        $this->account(true,true,false);
        $first=$this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'Testing-only-2026!'])->assertOk();
        $flow=$first->json('flow_id');$old=DB::table('verification_codes')->first();
        $this->assertNotEmpty($flow);
        $this->travel(121)->seconds();
        $this->postJson(route('auth.verify'),['code'=>$this->code(LoginVerification::class)])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson(route('auth.resend'),[],['X-DK-Flow'=>$flow,'X-Requested-With'=>'XMLHttpRequest'])->assertOk()->assertJsonPath('flow_id',$flow);
        $this->assertNotNull(DB::table('verification_codes')->where('id',$old->id)->value('consumed_at'));
        $this->postJson(route('auth.verify'),['code'=>$this->code(LoginVerification::class)],['X-DK-Flow'=>$flow,'X-Requested-With'=>'XMLHttpRequest'])->assertOk()->assertJsonPath('stage','force-password');
    }
    public function test_failed_resend_preserves_previous_code_and_flow(): void
    {
        $this->account(true,false,false);
        $first=$this->postJson(route('auth.login'),['identifier'=>'admin','password'=>'Testing-only-2026!'])->assertOk();
        $flow=$first->json('flow_id');$old=DB::table('verification_codes')->first();$code=$this->code(LoginVerification::class);
        $this->travel(46)->seconds();
        config(['mail.default'=>'log']);
        $this->postJson(route('auth.resend'),[],['X-DK-Flow'=>$flow,'X-Requested-With'=>'XMLHttpRequest'])->assertStatus(503)->assertJsonPath('retry_after',45);
        $this->assertNull(DB::table('verification_codes')->where('id',$old->id)->value('consumed_at'));
        $this->getJson(route('auth.session'))->assertOk()->assertJsonPath('flow_id',$flow);
        config(['mail.default'=>'smtp']);
        $this->postJson(route('auth.verify'),['code'=>$code],['X-DK-Flow'=>$flow,'X-Requested-With'=>'XMLHttpRequest'])->assertOk()->assertJsonPath('stage','done');
    }
    public function test_failed_initial_recovery_can_resend_to_the_same_account(): void
    {
        $u=$this->account();
        config(['mail.default'=>'log']);
        $start=$this->postJson(route('auth.recovery.start'),['email'=>$u->email])->assertOk()->assertJsonPath('stage','reset-verify');
        $flow=$start->json('flow_id');Mail::assertNothingSent();
        $this->travel(46)->seconds();config(['mail.default'=>'smtp']);
        $this->postJson(route('auth.account.resend'),[],['X-DK-Flow'=>$flow,'X-Requested-With'=>'XMLHttpRequest'])->assertOk()->assertJsonPath('flow_id',$flow);
        $this->postJson(route('auth.recovery.verify'),['code'=>$this->code()],['X-DK-Flow'=>$flow,'X-Requested-With'=>'XMLHttpRequest'])->assertOk()->assertJsonPath('stage','reset');
        $this->assertGuest();
    }
    public function test_wrong_tab_flow_is_rejected_and_page_keeps_flow_identifier(): void
    {
        $start=$this->postJson(route('auth.register'),['name'=>'Test','email'=>'new@example.test','password'=>'Testing-only-2026!','password_confirmation'=>'Testing-only-2026!'])->assertOk();
        $flow=$start->json('flow_id');$this->assertNotEmpty($flow);
        $this->get(route('front.account'))->assertOk()->assertSee('data-flow-id="'.$flow.'"',false);
        $this->getJson(route('auth.session'))->assertOk()->assertJsonPath('flow_id',$flow)->assertJsonStructure(['csrf_token']);
        $this->postJson(route('auth.register.verify'),['code'=>$this->code()],['X-DK-Flow'=>'other-tab','X-Requested-With'=>'XMLHttpRequest'])->assertStatus(409);
        $this->postJson(route('auth.cancel'),[],['X-DK-Flow'=>'other-tab','X-Requested-With'=>'XMLHttpRequest'])->assertStatus(409);
        $this->postJson(route('auth.register.verify'),['code'=>$this->code()],['X-DK-Flow'=>$flow,'X-Requested-With'=>'XMLHttpRequest'])->assertOk()->assertJsonPath('stage','done');
    }
    public function test_google_verified_callback_creates_customer_only_with_pending_proof(): void
    {
        $google=new \Laravel\Socialite\Two\User();
        $google->setRaw(['email_verified'=>true])->map(['id'=>'google-test-subject','name'=>'Google Test','email'=>'google@example.test']);
        $provider=\Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($google);
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
        $this->get(route('auth.google.callback'))->assertRedirect(route('front.account'));
        $this->assertGuest();$this->assertSame(0,User::count());
        $flow=$this->getJson(route('auth.session'))->assertOk()->assertJsonPath('stage','google-complete')->json('flow_id');
        $this->postJson(route('auth.google.finish'),['skip'=>true,'role_id'=>1],['X-DK-Flow'=>$flow,'X-Requested-With'=>'XMLHttpRequest'])->assertOk()->assertJsonPath('stage','done');
        $u=User::query()->sole();$this->assertSame('customer',$u->account_type);$this->assertNull($u->role_id);$this->assertAuthenticatedAs($u);
        $this->assertSame('google-test-subject',DB::table('auth_identities')->value('provider_user_id'));
    }

    private function setupData(): array
    {
        return ['setup_key'=>str_repeat('a',64),'name'=>'Owner setup','username'=>'newowner','email'=>'setup-owner@example.test','password'=>'Chosen-password-2026!','password_confirmation'=>'Chosen-password-2026!'];
    }

    public function test_web_setup_is_disabled_without_configured_secret(): void
    {
        config(['dar-owner.setup_key_hash'=>null]);
        $this->get(route('auth.setup'))->assertNotFound();
        $this->postJson(route('auth.setup.store'),$this->setupData())->assertNotFound();
        $this->assertSame(0,User::count());
    }

    public function test_home_and_account_automatically_open_setup_only_before_initialization(): void
    {
        // This integration case renders the real storefront after provisioning,
        // so it needs all production schema and reference rows, not the auth-only fixture.
        $connection='dar_account_home_test';
        config(['database.connections.'.$connection=>[
            'driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true,
        ]]);
        DB::purge($connection);
        DB::setDefaultConnection($connection);
        $this->assertSame('sqlite',DB::connection()->getDriverName());
        $this->assertSame(':memory:',DB::connection()->getDatabaseName());
        $this->artisan('migrate',['--database'=>$connection,'--force'=>true])->assertExitCode(0);
        $this->artisan('db:seed',['--database'=>$connection,'--class'=>\Database\Seeders\DarAlKurdiFoundationSeeder::class,'--force'=>true])->assertExitCode(0);
        $this->assertSame(0,User::count());

        $data=$this->setupData();
        config(['dar-owner.setup_key_hash'=>hash('sha256',$data['setup_key'])]);
        $this->get('/')->assertRedirect(route('auth.setup'));
        $this->get(route('front.account'))->assertRedirect(route('auth.setup'));
        $this->postJson(route('auth.setup.store'),$data)->assertOk()->assertJsonPath('setup_complete',true);
        $this->get(route('front.account'))->assertOk();
        $this->get(route('auth.setup'))->assertNotFound();
        $this->get('/')->assertOk();
    }

    public function test_legacy_create_owner_command_is_removed(): void
    {
        $this->assertArrayNotHasKey('dar:create-owner', \Illuminate\Support\Facades\Artisan::all());
    }

    public function test_setup_requires_key_creates_only_one_owner_and_preserves_customers(): void
    {
        $customer=$this->account(); $hash=$customer->password;
        $data=$this->setupData();config(['dar-owner.setup_key_hash'=>hash('sha256',$data['setup_key'])]);
        $this->get(route('auth.setup'))->assertOk()->assertSee('تهيئة دار الكردي');
        $this->postJson(route('auth.setup.store'),array_replace($data,['setup_key'=>str_repeat('b',64)]))->assertUnprocessable()->assertJsonValidationErrors('setup_key');
        $this->assertSame(1,User::count());
        $this->postJson(route('auth.setup.store'),$data+['role_id'=>999,'account_type'=>'customer','email_verified_at'=>now()])->assertOk()->assertJsonPath('setup_complete',true);
        $this->assertGuest();
        $owner=User::where('username','newowner')->sole();
        $this->assertSame('admin',$owner->account_type);$this->assertSame(1,$owner->role_id);$this->assertNull($owner->email_verified_at);$this->assertFalse($owner->must_change_password);
        $this->assertTrue(Hash::check($data['password'],$owner->password));$this->assertSame($hash,$customer->fresh()->password);
        $this->assertDatabaseHas('store_settings',['setting_key'=>'system.owner_initialized','is_public'=>false]);
        $this->get(route('auth.setup'))->assertNotFound();
        $this->postJson(route('auth.setup.store'),$data)->assertNotFound();
        $owner->forceDelete();
        $this->postJson(route('auth.setup.store'),$data)->assertNotFound();
        $this->assertSame(1,User::count());
    }

    public function test_new_owner_keeps_chosen_password_and_enters_dashboard_after_email_proof(): void
    {
        $data=$this->setupData();
        config(['dar-owner.setup_key_hash'=>hash('sha256',$data['setup_key'])]);
        $this->postJson(route('auth.setup.store'),$data+['must_change_password'=>true])->assertOk()->assertJsonPath('setup_complete',true);
        $owner=User::where('username',$data['username'])->sole();
        $originalHash=$owner->password;
        $this->assertFalse($owner->must_change_password);
        $this->assertNull($owner->email_verified_at);
        $this->assertGuest();
        $this->postJson(route('auth.login'),['identifier'=>$data['username'],'password'=>$data['password']])->assertOk()->assertJsonPath('stage','login-verify');
        $this->assertGuest();
        $this->postJson(route('auth.verify'),['code'=>$this->code(LoginVerification::class)])->assertOk()->assertJsonPath('stage','done')->assertJsonPath('redirect',route('admin.preview',['section'=>'dashboard']));
        $this->assertAuthenticatedAs($owner);
        $this->assertNotNull($owner->fresh()->email_verified_at);
        $this->assertFalse($owner->fresh()->must_change_password);
        $this->assertSame($originalHash,$owner->fresh()->password);
        $this->assertTrue(Hash::check($data['password'],$owner->fresh()->password));
    }

    public function test_setup_refuses_existing_owner_and_backfills_permanent_seal(): void
    {
        $owner=$this->account(true,true,false);$hash=$owner->password;
        $data=$this->setupData();config(['dar-owner.setup_key_hash'=>hash('sha256',$data['setup_key'])]);
        $this->get(route('auth.setup'))->assertNotFound();
        $this->assertDatabaseHas('store_settings',['setting_key'=>'system.owner_initialized']);
        $this->assertSame($hash,$owner->fresh()->password);
        $owner->forceDelete();
        $this->postJson(route('auth.setup.store'),$data)->assertNotFound();
    }

    public function test_setup_rejects_conflicting_customer_without_changing_role(): void
    {
        $customer=$this->account();$data=$this->setupData();$data['email']=$customer->email;
        config(['dar-owner.setup_key_hash'=>hash('sha256',$data['setup_key'])]);
        $this->postJson(route('auth.setup.store'),$data)->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame('customer',$customer->fresh()->account_type);$this->assertNull($customer->fresh()->role_id);
        $this->assertDatabaseMissing('store_settings',['setting_key'=>'system.owner_initialized']);
    }
}
