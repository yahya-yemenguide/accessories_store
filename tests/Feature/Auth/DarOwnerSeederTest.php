<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DarOwnerSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DarOwnerSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Never run against the store database.
        config([
            'database.default' => 'dar_owner_test',
            'database.connections.dar_owner_test' => ['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true],
            'dar-owner.name' => 'Test owner', 'dar-owner.email' => 'owner@example.test',
            'dar-owner.username' => 'admin', 'dar-owner.password' => 'Test-only-bootstrap-2026!',
            'dar-owner.setup_key_hash' => null,
        ]);
        DB::purge('dar_owner_test');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::create('store_settings',function(Blueprint $t){$t->id();$t->string('setting_group');$t->string('setting_key')->unique();$t->json('setting_value');$t->string('value_type');$t->string('label');$t->boolean('is_public')->default(false);$t->timestamps();});
        Schema::create('status_groups', function (Blueprint $t) {$t->id();$t->string('code');$t->boolean('is_active');});
        Schema::create('statuses', function (Blueprint $t) {$t->id();$t->unsignedBigInteger('group_id');$t->string('code');$t->string('behavior_key');$t->boolean('is_active');});
        Schema::create('roles', function (Blueprint $t) {$t->id();$t->string('code')->unique();$t->unsignedBigInteger('status_id');});
        Schema::create('permissions', function (Blueprint $t) {$t->id();$t->string('code');$t->boolean('is_active');});
        Schema::create('role_permissions', function (Blueprint $t) {$t->id();$t->unsignedBigInteger('role_id');$t->unsignedBigInteger('permission_id');});
        Schema::create('users', function (Blueprint $t) {$t->id();$t->string('name');$t->string('email')->unique();$t->string('username')->nullable()->unique();$t->string('password');$t->string('account_type')->default('customer');$t->unsignedBigInteger('role_id')->nullable();$t->unsignedBigInteger('status_id')->nullable();$t->boolean('must_change_password')->default(false);$t->timestamp('email_verified_at')->nullable();$t->timestamps();$t->softDeletes();});
        DB::table('status_groups')->insert([['id'=>1,'code'=>'accounts','is_active'=>true],['id'=>2,'code'=>'roles','is_active'=>true]]);
        DB::table('statuses')->insert([['id'=>1,'group_id'=>1,'code'=>'active','behavior_key'=>'active','is_active'=>true],['id'=>2,'group_id'=>2,'code'=>'active','behavior_key'=>'active','is_active'=>true]]);
        DB::table('roles')->insert(['id'=>1,'code'=>'owner','status_id'=>2]);
        DB::table('permissions')->insert(['id'=>1,'code'=>'dashboard.view','is_active'=>true]);
        DB::table('role_permissions')->insert(['role_id'=>1,'permission_id'=>1]);
    }

    public function test_empty_database_creates_owner_once_without_resetting_credentials(): void
    {
        $this->seed(DarOwnerSeeder::class);
        $owner = User::query()->sole();
        $this->assertSame('admin', $owner->account_type);
        $this->assertSame(1, $owner->role_id);
        $this->assertSame(1, $owner->status_id);
        $this->assertNull($owner->email_verified_at);
        $this->assertTrue($owner->must_change_password);
        $this->assertTrue(Hash::check('Test-only-bootstrap-2026!', $owner->password));
        $this->assertDatabaseHas('store_settings',['setting_key'=>'system.owner_initialized']);
        $owner->password = Hash::make('New-test-password-2026!');
        $owner->must_change_password = false;
        $owner->save();
        config(['dar-owner.password'=>null]);
        $this->seed(DarOwnerSeeder::class);
        $this->assertSame(1, DB::table('users')->count());
        $this->assertTrue(Hash::check('New-test-password-2026!', $owner->fresh()->password));
        $this->assertFalse($owner->fresh()->must_change_password);
        $owner->delete();
        $this->seed(DarOwnerSeeder::class);
        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(0, User::query()->count());
        $owner->forceDelete();
        config(['dar-owner.password'=>'Test-only-bootstrap-2026!']);
        $this->seed(DarOwnerSeeder::class);
        $this->assertSame(0, DB::table('users')->count());
    }

    public function test_nonempty_users_table_is_not_modified(): void
    {
        $customer = User::create(['name'=>'Customer', 'email'=>'customer@example.test', 'password'=>Hash::make('Test-customer-password!')]);
        $this->seed(DarOwnerSeeder::class);
        $this->assertSame(1, DB::table('users')->count());
        $this->assertNull($customer->fresh()->role_id);
        $this->assertSame('customer', $customer->fresh()->account_type);
    }

    public function test_missing_bootstrap_secret_does_not_create_account(): void
    {
        config(['dar-owner.password'=>null]);
        try {
            $this->seed(DarOwnerSeeder::class);
            $this->fail('Expected missing bootstrap credential exception');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('DAR_OWNER_PASSWORD', $e->getMessage());
        }
        $this->assertSame(0, DB::table('users')->count());
    }

    public function test_web_setup_mode_defers_owner_creation_without_bootstrap_password(): void
    {
        config(['dar-owner.setup_key_hash'=>hash('sha256',str_repeat('a',64)), 'dar-owner.password'=>null]);
        $this->seed(DarOwnerSeeder::class);
        $this->assertSame(0,User::count());
        $this->assertDatabaseMissing('store_settings',['setting_key'=>'system.owner_initialized']);
    }
}
