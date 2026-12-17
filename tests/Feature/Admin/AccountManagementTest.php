<?php
namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\Shared\Auth\AccountStatus;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Hash,Schema};
use Tests\TestCase;

/** Isolated in-memory checks: never reset or migrate the store database. */
final class AccountManagementTest extends TestCase
{
    private User $owner;
    private string $base='/admin/user-management';
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'dar_management_test','database.connections.dar_management_test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true],
            'cache.default'=>'array','session.driver'=>'array','mail.default'=>'array','app.key'=>'base64:'.base64_encode(str_repeat('m',32))]);
        DB::purge('dar_management_test');$this->assertSame(':memory:',DB::connection()->getDatabaseName());
        Schema::create('status_groups',function(Blueprint $t){$t->id();$t->string('code');$t->boolean('is_active');});
        Schema::create('statuses',function(Blueprint $t){$t->id();$t->unsignedBigInteger('group_id');$t->string('code');$t->string('behavior_key');$t->string('name')->nullable();$t->boolean('is_active');});
        Schema::create('roles',function(Blueprint $t){$t->id();$t->string('name');$t->string('code')->unique();$t->text('description')->nullable();$t->unsignedBigInteger('status_id');$t->boolean('is_system')->default(false);$t->timestamps();});
        Schema::create('permissions',function(Blueprint $t){$t->id();$t->string('code')->unique();$t->string('name');$t->string('module');$t->boolean('is_active');});
        Schema::create('role_permissions',function(Blueprint $t){$t->id();$t->unsignedBigInteger('role_id');$t->unsignedBigInteger('permission_id');$t->unsignedBigInteger('granted_by')->nullable();$t->timestamps();$t->unique(['role_id','permission_id']);$t->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();});
        Schema::create('users',function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('username')->nullable()->unique();$t->string('password');$t->string('account_type')->default('customer');$t->unsignedBigInteger('role_id')->nullable();$t->unsignedBigInteger('status_id');$t->boolean('must_change_password')->default(false);$t->timestamp('email_verified_at')->nullable();$t->timestamp('last_login_at')->nullable();$t->string('phone')->nullable();$t->string('phone_alt')->nullable();$t->string('avatar')->nullable();$t->string('first_name')->nullable();$t->string('last_name')->nullable();$t->string('employee_number')->nullable()->unique();$t->date('hire_date')->nullable();$t->text('suspension_reason')->nullable();$t->rememberToken();$t->timestamps();$t->softDeletes();});
        Schema::create('verification_codes',function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');$t->dateTime('consumed_at')->nullable();$t->timestamps();});
        Schema::create('audit_logs',function(Blueprint $t){$t->id();$t->unsignedBigInteger('actor_id')->nullable();$t->string('action_code');$t->string('entity_type');$t->unsignedBigInteger('entity_id')->nullable();$t->text('description');$t->string('result');$t->json('old_values')->nullable();$t->json('new_values')->nullable();$t->string('ip_address')->nullable();$t->text('user_agent')->nullable();$t->dateTime('created_at');});
        Schema::create('orders',function(Blueprint $t){$t->id();$t->unsignedBigInteger('user_id');});
        DB::table('status_groups')->insert([['id'=>1,'code'=>'accounts','is_active'=>true],['id'=>2,'code'=>'roles','is_active'=>true]]);
        foreach([[1,1,'active'],[2,1,'suspended'],[3,2,'active'],[4,1,'pending'],[5,1,'archived'],[6,2,'inactive']] as [$id,$g,$s])DB::table('statuses')->insert(['id'=>$id,'group_id'=>$g,'code'=>$s,'behavior_key'=>$s,'is_active'=>true]);
        DB::table('roles')->insert([['id'=>1,'name'=>'Owner','code'=>'owner','status_id'=>3,'is_system'=>true],['id'=>2,'name'=>'Sales','code'=>'sales','status_id'=>3,'is_system'=>false],['id'=>3,'name'=>'Delegate','code'=>'delegate','status_id'=>3,'is_system'=>false]]);
        foreach(['dashboard.view','roles.view','roles.manage','employees.view','employees.manage','customers.view','customers.manage','audit.view','orders.view'] as $i=>$code){
            $id=$i+1;DB::table('permissions')->insert(['id'=>$id,'code'=>$code,'name'=>$code,'module'=>explode('.',$code)[0],'is_active'=>true]);DB::table('role_permissions')->insert(['role_id'=>1,'permission_id'=>$id]);
        }
        foreach([2,3,4,5] as $id)DB::table('role_permissions')->insert(['role_id'=>3,'permission_id'=>$id]);
        DB::table('role_permissions')->insert(['role_id'=>2,'permission_id'=>9]);
        $this->owner=$this->newUser('owner','admin',1);
    }
    private function newUser(string $name,string $type,?int $role): User
    {
        $u=new User();$u->name=$name;$u->email=$name.'@example.com';$u->username=$name;$u->password=Hash::make('Example-only-2026!');$u->account_type=$type;$u->role_id=$role;$u->status_id=1;$u->email_verified_at=now();$u->save();return $u;
    }
    private function loginAs(User $u): void
    {
        $this->actingAs($u)->withSession(['dar.login.fingerprint'=>app(AccountStatus::class)->fingerprint($u)]);
    }
    public function test_unused_seed_roles_are_hidden_and_can_be_realized_without_deletion(): void
    {
        DB::table('roles')->insert(['id'=>4,'name'=>'مسؤول المخزون','code'=>'inventory','status_id'=>3,'is_system'=>false]);
        $this->loginAs($this->owner);
        $this->getJson($this->base.'/roles')->assertOk()->assertJsonMissing(['id'=>4,'code'=>'inventory']);
        $this->assertDatabaseHas('roles',['id'=>4,'code'=>'inventory']);
        $created=$this->postJson($this->base.'/roles',['name'=>'مسؤول المخزون','active'=>true,'permissions'=>[1]])->assertOk()->json();
        $this->assertSame(4,$created['id']);
        $this->getJson($this->base.'/roles')->assertOk()->assertJsonFragment(['name'=>'مسؤول المخزون']);
    }
    public function test_employee_create_permission_does_not_authorize_employee_edit_or_status(): void
    {
        DB::table('permissions')->insert(['id'=>10,'code'=>'employees.create','name'=>'Create','module'=>'employees','is_active'=>true]);
        DB::table('roles')->insert(['id'=>5,'name'=>'Creator','code'=>'creator','status_id'=>3,'is_system'=>false]);
        foreach([4,10,9] as $pid)DB::table('role_permissions')->insert(['role_id'=>5,'permission_id'=>$pid]);
        $creator=$this->newUser('creator','employee',5);
        $this->loginAs($creator);
        $created=$this->postJson($this->base.'/employees',['first'=>'New','last'=>'Staff','username'=>'newstaff','email'=>'newstaff@example.com','role_id'=>2,'password'=>'Temporary-test-123!'])->assertOk()->json();
        $this->patchJson($this->base.'/employees/'.$created['id'].'/status',['active'=>false])->assertForbidden();
        $this->putJson($this->base.'/employees/'.$created['id'],['first'=>'New','last'=>'Staff','username'=>'newstaff','email'=>'newstaff@example.com','role_id'=>2])->assertForbidden();
    }
    public function test_roles_use_eight_per_page_and_search_all_records(): void
    {
        for($i=10;$i<20;$i++)DB::table('roles')->insert(['id'=>$i,'code'=>'custom_test_'.$i,'name'=>'دور '.$i,'status_id'=>3,'is_system'=>false]);
        $this->loginAs($this->owner);
        $first=$this->getJson($this->base.'/roles?page=1')->assertOk()->json();
        $this->assertCount(8,$first['items']);
        $this->assertGreaterThan(8,$first['total']);
        $this->assertGreaterThan(1,$first['pages']);
        $second=$this->getJson($this->base.'/roles?page=2')->assertOk()->json();
        $this->assertEmpty(array_intersect(array_column($first['items'],'id'),array_column($second['items'],'id')));
        $filtered=$this->getJson($this->base.'/roles?q='.urlencode('دور 19'))->assertOk()->json();
        $this->assertSame(1,$filtered['total']);
        $this->assertSame(19,$filtered['items'][0]['id']);
        $this->assertSame($first['metrics'],$filtered['metrics']);
    }
    public function test_audit_label_subject_filter_and_pagination_do_not_expose_auth_payloads(): void
    {
        $this->loginAs($this->owner);
        for($i=0;$i<10;$i++)DB::table('audit_logs')->insert([
            'actor_id'=>$this->owner->id,'action_code'=>$i===0?'auth.login_otp':'auth.login',
            'entity_type'=>'users','entity_id'=>$this->owner->id,'description'=>'auth.login',
            'result'=>'success','created_at'=>now(),'old_values'=>json_encode(['sensitive_dummy'=>'not returned'])
        ]);
        $data=$this->getJson($this->base.'/audit?page=1')->assertOk()->json();
        $this->assertCount(8,$data['items']);$this->assertSame(10,$data['total']);
        $filtered=$this->getJson($this->base.'/audit?q='.urlencode('التحقق من رمز تسجيل الدخول'))->assertOk()->json();
        $this->assertSame(1,$filtered['total']);
        $this->assertSame('التحقق من رمز تسجيل الدخول',$filtered['items'][0]['label']);
        $this->assertSame($this->owner->name,$filtered['items'][0]['entity_name']);
        $this->assertNull($filtered['items'][0]['old_values']);
        $this->assertSame(10,$filtered['metrics'][0]);
    }
    public function test_audit_groups_real_accounts_and_scopes_history_without_duplicate_events(): void
    {
        $employee=$this->newUser('staff','employee',2);
        $customer=$this->newUser('buyer','customer',null);
        $this->loginAs($this->owner);
        foreach([
            [$this->owner->id,'auth.login','users',$this->owner->id],
            [$this->owner->id,'admin.accounts.employee.updated','users',$employee->id],
            [$employee->id,'auth.logout','users',$employee->id],
            [null,'auth.login_failed','users',null],
        ] as [$actor,$action,$entity,$id])DB::table('audit_logs')->insert([
            'actor_id'=>$actor,'action_code'=>$action,'entity_type'=>$entity,'entity_id'=>$id,
            'description'=>$action,'result'=>$actor?'success':'failed','created_at'=>now(),
        ]);
        $data=$this->getJson($this->base.'/audit?view=accounts')->assertOk()->json();
        $byId=collect($data['items'])->keyBy('id');
        $this->assertSame(3,$data['total']);
        $this->assertSame($this->owner->id,$data['items'][0]['id']);
        $this->assertSame('الأدمن',$byId[$this->owner->id]['role']);
        $this->assertSame(2,$byId[$this->owner->id]['operations_count']);
        $this->assertSame(2,$byId[$employee->id]['operations_count']);
        $this->assertSame(0,$byId[$customer->id]['operations_count']);
        $this->assertSame(4,$data['metrics'][0]);
        $this->assertSame(1,$data['unassigned_count']);
        $employeeHistory=$this->getJson($this->base.'/audit?account='.$employee->id)->assertOk()->json();
        $this->assertSame(2,$employeeHistory['total']);
        $this->assertSame(2,$employeeHistory['account_total']);
        $this->assertSame(['performed','affected'],array_column($employeeHistory['items'],'relation'));
        $this->assertNotContains('auth.login',array_column($employeeHistory['items'],'action_code'));
        $this->getJson($this->base.'/audit?account='.$customer->id)->assertOk()->assertJsonPath('total',0);
        $this->getJson($this->base.'/audit?account=unassigned')->assertOk()->assertJsonPath('total',1)->assertJsonPath('items.0.label','محاولة تسجيل دخول فاشلة');
        $this->getJson($this->base.'/audit?view=accounts&kind=employee')->assertOk()->assertJsonPath('total',1);
        $this->getJson($this->base.'/audit?view=accounts&q='.urlencode('الأدمن'))->assertOk()->assertJsonPath('total',1);
        $this->getJson($this->base.'/roles')->assertOk()->assertJsonFragment(['name'=>'الأدمن','code'=>'owner']);
        $this->loginAs($employee);
        $this->getJson($this->base.'/audit?view=accounts')->assertForbidden();
    }

    public function test_guest_and_customer_cannot_access_admin_api(): void
    {
        $this->getJson($this->base.'/roles')->assertUnauthorized();
        $this->loginAs($this->newUser('customer','customer',null));$this->getJson($this->base.'/roles')->assertForbidden();
    }
    public function test_owner_can_create_and_change_role_but_owner_is_protected(): void
    {
        $this->loginAs($this->owner);
        $v=$this->postJson($this->base.'/roles',['name'=>'New','active'=>true,'permissions'=>[6,7]])->assertOk()->json();
        $id=$v['id'];$this->assertDatabaseHas('role_permissions',['role_id'=>$id,'permission_id'=>7]);
        $this->patchJson($this->base.'/roles/'.$id.'/status',['active'=>false])->assertOk();$this->assertDatabaseHas('roles',['id'=>$id,'status_id'=>6]);
        $this->deleteJson($this->base.'/roles/'.$id)->assertOk();$this->assertDatabaseMissing('roles',['id'=>$id]);
        $this->patchJson($this->base.'/roles/1/status',['active'=>false])->assertForbidden();
        $this->patchJson($this->base.'/employees/'.$this->owner->id.'/status',['active'=>false])->assertForbidden();
    }
    public function test_delegated_actor_cannot_grant_higher_rights_or_edit_own_role(): void
    {
        $this->loginAs($this->newUser('manager','employee',3));
        $this->postJson($this->base.'/roles',['name'=>'Bad','active'=>true,'permissions'=>[8]])->assertForbidden();
        $this->putJson($this->base.'/roles/3',['name'=>'Self','active'=>true,'permissions'=>[2,3]])->assertForbidden();
        $this->postJson($this->base.'/roles',['name'=>'Lower','active'=>true,'permissions'=>[4]])->assertOk();
        $this->getJson($this->base.'/customers')->assertForbidden();
    }
    public function test_employee_creation_uses_one_time_temporary_credential_and_role_revocation(): void
    {
        $this->loginAs($this->owner);
        $v=$this->postJson($this->base.'/employees',['first'=>'Ali','last'=>'Saleh','username'=>'ali','email'=>'ali@example.com','role_id'=>2,'password'=>'Temporary-test-123!'])->assertOk()->json();
        $u=User::findOrFail($v['id']);$this->assertTrue($u->must_change_password);$this->assertNull($u->email_verified_at);$this->assertTrue(Hash::check($v['temporary_password'],$u->password));
        $fp=app(AccountStatus::class)->fingerprint($u);
        $this->patchJson($this->base.'/roles/2/status',['active'=>false])->assertOk();$this->assertNotSame($fp,app(AccountStatus::class)->fingerprint($u->fresh()));
        $this->deleteJson($this->base.'/roles/2')->assertUnprocessable();
        $this->getJson($this->base.'/employees')->assertOk()->assertJsonMissingPath('items.0.password');
        $this->assertDatabaseHas('audit_logs',['action_code'=>'admin.accounts.employee.created','actor_id'=>$this->owner->id,'entity_id'=>$u->id]);
    }
    public function test_customer_status_uses_existing_reference_states_and_revokes_session(): void
    {
        $u=$this->newUser('customer','customer',null);$fp=app(AccountStatus::class)->fingerprint($u);$this->loginAs($this->owner);
        $this->patchJson($this->base.'/customers/'.$u->id.'/status',['active'=>false,'reason'=>'test'])->assertOk();
        $this->assertDatabaseHas('users',['id'=>$u->id,'status_id'=>2]);
        $this->patchJson($this->base.'/customers/'.$u->id.'/status',['active'=>true])->assertOk();
        $this->assertNotSame($fp,app(AccountStatus::class)->fingerprint($u->fresh()));
    }
    public function test_self_password_change_requires_proof_and_keeps_current_session(): void
    {
        $this->loginAs($this->owner);$fp=app(AccountStatus::class)->fingerprint($this->owner);
        $this->postJson($this->base.'/profile/password',['current_password'=>'wrong','password'=>'New-example-2026!','password_confirmation'=>'New-example-2026!'])->assertUnprocessable();
        $this->postJson($this->base.'/profile/password',['current_password'=>'Example-only-2026!','password'=>'New-example-2026!','password_confirmation'=>'New-example-2026!'])->assertOk();
        $this->assertNotSame($fp,app(AccountStatus::class)->fingerprint($this->owner->fresh()));
        $this->assertTrue(Hash::check('New-example-2026!',$this->owner->fresh()->password));
    }
}
