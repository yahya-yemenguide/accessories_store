<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Shared\Auth\AccountAccess;
use Illuminate\Support\Facades\{DB,Hash,Storage};
use Tests\TestCase;

final class DarCustomerProfileLiveTest extends TestCase
{
    private User $customer;
    private User $other;
    private int $region;
    private int $area;

    protected function setUp(): void
    {
        parent::setUp();
        // Fail closed before creating any table: NEVER use a real project's database.
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' ||
            config('database.connections.sqlite.database') !== ':memory:') {
            $this->markTestSkipped('This test requires an isolated SQLite in-memory database.');
        }
        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_12_14_000001_dar_create_status_groups_table.php',
            '2026_12_14_000002_dar_create_statuses_table.php',
            '2026_12_14_000003_dar_create_roles_table.php',
            '2026_12_14_000006_dar_create_delivery_regions_table.php',
            '2026_12_14_000007_dar_create_delivery_areas_table.php',
            '2026_12_14_000008_dar_create_customer_addresses_table.php',
            '2026_12_14_000009_dar_create_user_preferences_table.php',
            '2026_12_14_000062_dar_extend_users.php',
        ] as $migration) (require database_path('migrations/'.$migration))->up();

        $group=DB::table('status_groups')->insertGetId(['name'=>'الحسابات','code'=>'accounts']);
        $status=DB::table('statuses')->insertGetId(['group_id'=>$group,'name'=>'نشط','code'=>'active','behavior_key'=>'active','color'=>'green','icon'=>'check']);
        $this->customer=$this->makeCustomer('one@example.test',$status);
        $this->other=$this->makeCustomer('two@example.test',$status);
        $this->region=DB::table('delivery_regions')->insertGetId(['name'=>'صنعاء','code'=>'test-sana','delivery_fee'=>500]);
        $this->area=DB::table('delivery_areas')->insertGetId(['region_id'=>$this->region,'name'=>'منطقة الاختبار','delivery_fee'=>800]);
    }

    private function makeCustomer(string $email,int $status):User
    {
        $user=new User;
        $user->forceFill(['name'=>'عميل الاختبار','email'=>$email,'password'=>Hash::make('Original123!'),'email_verified_at'=>now(),'account_type'=>'customer','status_id'=>$status]);
        $user->save();return $user;
    }

    private function signIn(User $user):void
    {
        $this->actingAs($user)->withSession(['dar.login.fingerprint'=>app(AccountAccess::class)->fingerprint($user)]);
    }

    private function address(array $extras=[]):array
    {
        return array_replace(['label'=>'المنزل','region_id'=>$this->region,'area_id'=>$this->area,'city'=>'صنعاء','district'=>'حي الاختبار','street'=>'شارع الاختبار','default'=>false],$extras);
    }

    public function test_guest_cannot_read_private_profile():void
    {
        $this->getJson('/customer/profile/state')->assertUnauthorized();
    }

    public function test_profile_and_preferences_persist_and_email_cannot_be_changed_here():void
    {
        $this->signIn($this->customer);
        $this->postJson('/customer/profile/save',['name'=>'اسم جديد','phone'=>'+967771234567','phoneAlt'=>null,'email'=>'blocked@example.test'])
            ->assertOk()->assertJsonPath('profile.name','اسم جديد')->assertJsonPath('profile.email','one@example.test');
        $this->assertDatabaseHas('users',['id'=>$this->customer->id,'name'=>'اسم جديد','phone'=>'+967771234567','email'=>'one@example.test']);
        $this->postJson('/customer/profile/save',['name'=>'اسم جديد','phone'=>'+9677712345678'])->assertUnprocessable();
        $this->postJson('/customer/preferences',['theme'=>'dark','offers'=>true,'currency'=>'YER-ADE'])->assertOk();
        $this->postJson('/customer/preferences',['digits'=>'latn'])->assertOk();
        $this->getJson('/customer/preferences')->assertOk()->assertJsonPath('preferences.theme','dark')->assertJsonPath('preferences.offers',true)->assertJsonPath('preferences.currency','YER-ADE')->assertJsonPath('preferences.digits','latn');
        $this->assertDatabaseCount('user_preferences',1);
    }

    public function test_address_ownership_default_and_area_validation():void
    {
        $this->signIn($this->customer);
        $first=$this->postJson('/customer/addresses',$this->address())->assertOk()->assertJsonPath('addresses.0.default',true)->json('addresses.0.id');
        $second=$this->postJson('/customer/addresses',$this->address(['label'=>'العمل','default'=>true]))->assertOk()->assertJsonPath('addresses.0.label','العمل')->json('addresses.0.id');
        $this->assertSame(1,DB::table('customer_addresses')->where('user_id',$this->customer->id)->where('is_default',true)->count());
        $otherRegion=DB::table('delivery_regions')->insertGetId(['name'=>'عدن','code'=>'test-aden']);
        $this->postJson('/customer/addresses',$this->address(['region_id'=>$otherRegion]))->assertUnprocessable();
        $this->signIn($this->other);
        $this->getJson('/customer/profile/state')->assertOk()->assertJsonCount(0,'profile.addresses');
        $this->postJson('/customer/addresses/'.$first,$this->address())->assertNotFound();
        $this->postJson('/customer/addresses/'.$second.'/action',['action'=>'delete'])->assertNotFound();
        $this->signIn($this->customer);
        $this->postJson('/customer/addresses/'.$second.'/action',['action'=>'delete'])->assertOk()->assertJsonPath('addresses.0.id',$first)->assertJsonPath('addresses.0.default',true);
        $this->assertDatabaseCount('customer_addresses',1);
    }

    public function test_avatar_stays_private_and_is_removed():void
    {
        Storage::fake('local');
        $this->signIn($this->customer);
        $image='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf/oAAAAASUVORK5CYII=';
        $this->postJson('/customer/profile/avatar',['photo'=>$image])->assertOk()->assertJsonStructure(['profile'=>['photo']]);
        $path=$this->customer->fresh()->avatar;
        Storage::disk('local')->assertExists($path);
        $this->signIn($this->other);
        $this->getJson('/customer/profile/avatar')->assertNotFound();
        $this->signIn($this->customer->fresh());
        $this->get('/customer/profile/avatar')->assertOk();
        $this->postJson('/customer/profile/avatar',['remove'=>true])->assertOk()->assertJsonPath('profile.photo',null);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_password_change_keeps_the_intended_session_authenticated():void
    {
        $this->signIn($this->customer);
        $response=$this->postJson('/customer/settings/password',['current'=>'Original123!','next'=>'NewPass123!','repeat'=>'NewPass123!'])->assertOk();
        $response->assertSessionHas('dar.login.fingerprint',app(AccountAccess::class)->fingerprint($this->customer->fresh()));
        $this->getJson('/customer/profile/state')->assertOk();
    }
}
