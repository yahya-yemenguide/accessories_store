<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\System\{BackupException,BackupHealth};
use App\Services\Shared\Auth\AccountService;
use App\Services\Shared\Engagement\ChatService;
use App\Services\Shared\Sales\{OrderMaintenance,SalesPolicy,SalesRules};
use App\Services\Shared\System\PrivateSettings;
use Illuminate\Support\Facades\{DB,Hash};
use Tests\TestCase;

final class DarProductionReadinessTest extends TestCase
{
    protected function setUp():void
    {
        parent::setUp();
        if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')$this->markTestSkipped('Requires isolated SQLite memory.');
        config(['cache.default'=>'array']);
        $this->artisan('migrate',['--force'=>true])->assertExitCode(0);
        $this->seed(\Database\Seeders\DarAlKurdiFoundationSeeder::class);
    }

    private function customer(string $email):User
    {
        return app(AccountService::class)->newCustomer('Test',$email,Hash::make('Local-test-password!'));
    }

    public function test_guest_chat_image_redirect_and_guest_chat_rejected():void
    {
        $this->get('/engagement/chat/image/1')->assertRedirect(route('front.account'));
        $this->getJson('/engagement/chat/image/1')->assertUnauthorized();
        $this->postJson('/customer/chat/action',['action'=>'send','text'=>'Guest'])->assertUnauthorized();
    }

    public function test_presence_is_private_and_expires():void
    {
        $this->postJson('/customer/chat/presence',['typing'=>true])->assertUnauthorized();
        $a=$this->customer('presence-a@example.invalid');
        $b=$this->customer('presence-b@example.invalid');
        $rules=app(SalesRules::class);$chat=app(ChatService::class);
        $presence=app(\App\Services\Shared\Engagement\ChatPresence::class);
        $staff=(new User)->forceFill(['name'=>'Staff','email'=>'presence-staff@example.invalid','username'=>'presence-staff','password'=>Hash::make('Local-test-password!'),'account_type'=>'admin','role_id'=>DB::table('roles')->where('code','owner')->value('id'),'status_id'=>$rules->id('accounts','active'),'email_verified_at'=>now(),'must_change_password'=>false]);$staff->save();
        [$ca,$cb]=DB::transaction(fn()=>[$chat->customerConversation($a,true),$chat->customerConversation($b,true)]);
        $presence->touch($staff,$ca,true);
        $this->assertTrue($presence->forCustomer($ca)['typing']);
        $this->assertFalse($presence->forCustomer($cb)['typing']);
        $presence->touch($a,$ca,true);
        $this->assertTrue($presence->forStaff($ca)['typing']);
        $this->assertFalse($presence->forStaff($cb)['online']);
        $this->travel(12)->seconds();
        $this->assertFalse($presence->forCustomer($ca)['typing']);
        $this->assertTrue($presence->forCustomer($ca)['online']);
        $this->travel(40)->seconds();
        $this->assertFalse($presence->forCustomer($ca)['online']);
        $this->assertNotNull($presence->forCustomer($ca)['lastSeen']);
        $this->travelBack();
    }

    public function test_reply_notices_are_private_and_read_cursor_is_bounded():void
    {
        $a=$this->customer('a@example.invalid');
        $b=$this->customer('b@example.invalid');
        $rules=app(SalesRules::class);$chat=app(ChatService::class);
        // A persisted staff actor with the same owner role as the normal dashboard.
        $staff=(new User)->forceFill(['name'=>'Staff','email'=>'staff@example.invalid','username'=>'test-staff','password'=>Hash::make('Local-test-password!'),'account_type'=>'admin','role_id'=>DB::table('roles')->where('code','owner')->value('id'),'status_id'=>$rules->id('accounts','active'),'email_verified_at'=>now(),'must_change_password'=>false]);
        $staff->save();
        DB::transaction(function()use($a,$staff,$chat){
            $c=$chat->customerConversation($a,true);
            $chat->send($a,$c,['text'=>'Question'],false);
            $chat->send($staff,$c,['text'=>'Private answer one'],true);
            $chat->send($staff,$c,['text'=>'Private answer two'],true);
        });
        $q=DB::table('notifications')->where('type','chat')->where('notifiable_id',$a->id);
        $this->assertSame(2,(clone $q)->count());
        $this->assertSame(0,DB::table('notifications')->where('type','chat')->where('notifiable_id',$b->id)->count());
        $this->assertNull($chat->customerState($b)['id']);
        $c=$chat->customerConversation($a);
        $this->assertStringNotContainsString('Private answer',(clone $q)->first()->data);
        $first=DB::table('messages')->where('conversation_id',$c->id)->where('sender_id',$staff->id)->min('id');
        $last=DB::table('messages')->where('conversation_id',$c->id)->max('id');
        $chat->action($a,$c,['action'=>'read','read_up_to'=>$first],false);
        $this->assertSame(1,(clone $q)->whereNull('read_at')->count());
        $chat->action($a,$c,['action'=>'read','read_up_to'=>$last],false);
        $this->assertSame(0,(clone $q)->whereNull('read_at')->count());
        $chat->action($a,$c,['action'=>'read','read_up_to'=>$first],false);
        $this->assertEquals($last,DB::table('conversation_participants')->where('user_id',$a->id)->where('conversation_id',$c->id)->value('last_read_message_id'));
    }

    public function test_chat_delivery_and_read_receipts_are_real_monotonic_and_private():void
    {
        $a=$this->customer('receipt-a@example.invalid');$b=$this->customer('receipt-b@example.invalid');
        $rules=app(SalesRules::class);$chat=app(ChatService::class);
        $staff=(new User)->forceFill(['name'=>'Staff','email'=>'receipt-staff@example.invalid','username'=>'receipt-staff',
            'password'=>Hash::make('Local-test-password!'),'account_type'=>'admin','role_id'=>DB::table('roles')->where('code','owner')->value('id'),
            'status_id'=>$rules->id('accounts','active'),'email_verified_at'=>now(),'must_change_password'=>false]);$staff->save();
        [$ca,$cb]=DB::transaction(fn()=>[$chat->customerConversation($a,true),$chat->customerConversation($b,true)]);
        DB::transaction(function()use($chat,$staff,$ca,$cb,$a){$chat->send($staff,$ca,['text'=>'Private A'],true);$chat->send($staff,$cb,['text'=>'Private B'],true);$chat->send($a,$ca,['text'=>'Customer A'],false);});
        $aid=(int)DB::table('messages')->where('conversation_id',$ca->id)->where('sender_id',$staff->id)->value('id');
        $bid=(int)DB::table('messages')->where('conversation_id',$cb->id)->value('id');
        $cid=(int)DB::table('messages')->where('conversation_id',$ca->id)->where('sender_id',$a->id)->value('id');
        $out=fn()=>collect($chat->history($staff,$ca,true)['messages'])->firstWhere('id',(string)$aid);
        $this->assertFalse($out()['delivered']);$this->assertFalse($out()['read']);
        $chat->receipt($a,$ca,$bid,false);
        $this->assertFalse($out()['delivered']);
        $chat->receipt($a,$ca,$aid,false);
        $this->assertTrue($out()['delivered']);$this->assertFalse($out()['read']);
        $chat->action($a,$ca,['action'=>'read','read_up_to'=>$aid],false);
        $this->assertTrue($out()['read']);
        $chat->action($a,$ca,['action'=>'unread'],false);
        $this->assertTrue($out()['read']);
        $incoming=fn()=>collect($chat->customerState($a)['messages'])->firstWhere('id',(string)$cid);
        $this->assertFalse($incoming()['delivered']);
        $chat->receipt($staff,$ca,$cid,true);
        $this->assertTrue($incoming()['delivered']);$this->assertFalse($incoming()['read']);
        $chat->action($staff,$ca,['action'=>'read','read_up_to'=>$cid],true);
        $this->assertTrue($incoming()['read']);
    }

    public function test_background_deliveries_and_presence_are_real_and_private():void
    {
        $a=$this->customer('activity-a@example.invalid');$b=$this->customer('activity-b@example.invalid');
        $rules=app(SalesRules::class);$chat=app(ChatService::class);
        $presence=app(\App\Services\Shared\Engagement\ChatPresence::class);
        $staff=(new User)->forceFill(['name'=>'Support','email'=>'activity-staff@example.invalid','username'=>'activity-staff',
            'password'=>Hash::make('Local-test-password!'),'account_type'=>'admin','role_id'=>DB::table('roles')->where('code','owner')->value('id'),
            'status_id'=>$rules->id('accounts','active'),'email_verified_at'=>now(),'must_change_password'=>false]);$staff->save();
        [$ca,$cb]=DB::transaction(fn()=>[$chat->customerConversation($a,true),$chat->customerConversation($b,true)]);
        DB::transaction(function()use($chat,$staff,$ca,$cb,$a){
            $chat->send($a,$ca,['text'=>'Question A'],false);
            $chat->send($staff,$ca,['text'=>'Answer A'],true);
            $chat->send($staff,$cb,['text'=>'Private B'],true);
        });
        $answer=$chat->pendingDeliveries($a,false);
        $this->assertCount(1,$answer);$this->assertSame('Answer A',$answer[0]['text']);
        $this->assertSame((string)$ca->id,$answer[0]['conversation']);
        $this->assertFalse(collect($chat->history($staff,$ca,true)['messages'])->firstWhere('id',$answer[0]['id'])['delivered']);
        $wrong=$chat->pendingDeliveries($b,false);
        $chat->acknowledgeDeliveries($a,false,$wrong);
        $this->assertCount(1,$chat->pendingDeliveries($b,false));
        $chat->acknowledgeDeliveries($a,false,$answer);
        $this->assertSame([],$chat->pendingDeliveries($a,false));
        $received=collect($chat->history($staff,$ca,true)['messages'])->firstWhere('id',$answer[0]['id']);
        $this->assertTrue($received['delivered']);$this->assertFalse($received['read']);
        $chat->action($a,$ca,['action'=>'read','read_up_to'=>(int)$answer[0]['id']],false);
        $this->assertTrue(collect($chat->history($staff,$ca,true)['messages'])->firstWhere('id',$answer[0]['id'])['read']);
        // An inbox delivery also works without opening the conversation.
        $incoming=$chat->pendingDeliveries($staff,true);
        $this->assertCount(1,$incoming);$this->assertSame('Question A',$incoming[0]['text']);
        $chat->acknowledgeDeliveries($staff,true,$incoming);
        $question=collect($chat->customerState($a)['messages'])->firstWhere('id',$incoming[0]['id']);
        $this->assertTrue($question['delivered']);$this->assertFalse($question['read']);
        // Existing messages provide an honest historical timestamp, never an online claim.
        $this->assertFalse($presence->forCustomer($ca)['online']);
        $this->assertNotNull($presence->forCustomer($ca)['lastSeen']);
        $presence->touch($staff,$ca,true);
        $presence->activity($staff);
        $this->assertTrue($presence->forCustomer($ca)['online']);
        $this->assertTrue($presence->forCustomer($ca)['typing']);
        $this->assertFalse($presence->forCustomer($cb)['typing']);
        $presence->touch($staff,$ca,false,true);
        $this->assertFalse($presence->forCustomer($ca)['typing']);
        DB::table('chat_presence')->where('user_id',$staff->id)->update(['last_seen_at'=>now()->subMinute()]);
        $this->assertFalse($presence->forCustomer($ca)['online']);
        $this->assertNotNull($presence->forCustomer($ca)['lastSeen']);
    }

    public function test_guest_cannot_receive_background_chat_envelopes():void
    {
        $this->postJson('/customer/chat/activity',['receipts'=>[]])->assertUnauthorized();
        $this->postJson('/admin/engagement-live/chat/activity',['receipts'=>[]])->assertUnauthorized();
    }

    public function test_chat_history_survives_unapplied_receipt_migration_and_repair_preserves_messages():void
    {
        $a=$this->customer('legacy-chat@example.invalid');
        $chat=app(ChatService::class);
        $c=DB::transaction(fn()=>$chat->customerConversation($a,true));
        DB::transaction(fn()=>$chat->send($a,$c,['text'=>'Permanent message'],false));
        $message=(int)DB::table('messages')->where('conversation_id',$c->id)->value('id');
        $schema=\Illuminate\Support\Facades\Schema::class;
        $schema::table('conversation_participants',fn($t)=>$t->dropColumn(['last_delivered_message_id','last_confirmed_read_message_id']));
        $legacy=app(ChatService::class);
        $state=$legacy->customerState($a);
        $this->assertSame('Permanent message',$state['messages'][0]['text']);
        $this->assertFalse($state['messages'][0]['delivered']);
        $this->assertFalse($state['messages'][0]['read']);
        $repair=require database_path('migrations/2026_12_20_020000_repair_chat_receipt_schema.php');
        $repair->up();$repair->up();
        $this->assertTrue($schema::hasColumns('conversation_participants',['last_delivered_message_id','last_confirmed_read_message_id']));
        $this->assertDatabaseHas('messages',['id'=>$message,'message_body'=>'Permanent message']);
        $this->assertSame('Permanent message',app(ChatService::class)->customerState($a)['messages'][0]['text']);
    }

    public function test_lifecycle_is_opt_in_and_return_policy_is_prospective():void
    {
        $p=app(SalesPolicy::class);
        $this->assertSame(0,$p->data()['reviewHours']);
        $this->assertSame(0,app(OrderMaintenance::class)->expire());
        $base=now()->startOfSecond();
        $this->travelTo($base);
        try {
            $old=(object)['created_at'=>$base->copy()->subDay(),'delivered_at'=>$base->copy()->subDay()];
            $p->save(24,7);
            $new=(object)['created_at'=>$base->copy()->addSecond(),'delivered_at'=>$base->copy()->addSecond()];
            $this->travelTo($base->copy()->addDays(8));
            $this->assertFalse($p->reviewExpired($old,$p->data()));
            $this->assertTrue($p->reviewExpired($new,$p->data()));
            $this->assertTrue($p->returnAllowed($old));
            $this->assertFalse($p->returnAllowed($new));
            $this->assertEquals($base->copy()->addSecond()->addDays(7),$p->returnDeadline($new));
            $p->save(24,14);
            $recent=(object)['delivered_at'=>now()->addSecond()];
            $this->travelTo($base->copy()->addDays(18));
            $this->assertTrue($p->returnAllowed($recent));
            $this->assertFalse($p->returnAllowed($new));
        } finally {$this->travelBack();}
    }

    public function test_backup_health_warns_when_scheduler_or_backup_fails():void
    {
        $h=app(BackupHealth::class);
        app(PrivateSettings::class)->put('backup.auto_enabled',true);
        $this->assertNotNull($h->state()['warning']);
        $h->heartbeat();
        $this->assertTrue($h->state()['schedulerOnline']);
        $h->start();
        $this->assertTrue($h->attemptedRecently());
        $h->failure(new BackupException('Test failure'));
        $this->assertStringContainsString('Test failure',$h->state()['warning']);
        $h->success();
        $this->assertNull($h->state()['warning']);
        $this->assertNotNull($h->state()['lastSuccess']);
    }

    public function test_sitemap_contains_only_visible_catalog_and_public_pages():void
    {
        $rules=app(SalesRules::class);
        $cat=DB::table('categories')->insertGetId(['name'=>'Public category','slug'=>'public-category','status_id'=>$rules->id('categories','active'),'is_visible'=>true]);
        $base=['category_id'=>$cat,'description'=>'Test','cost_price'=>10,'selling_price'=>20,'status_id'=>$rules->id('products','active'),'published_at'=>now()];
        $visible=DB::table('products')->insertGetId($base+['name'=>'Visible product','slug'=>'visible-product','sku'=>'VISIBLE','is_visible'=>true]);
        $hidden=DB::table('products')->insertGetId($base+['name'=>'Hidden product','slug'=>'hidden-product','sku'=>'HIDDEN','is_visible'=>false]);
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee(route('front.product.details',['id'=>$visible]),false)
            ->assertDontSee('<loc>'.route('front.product.details',['id'=>$hidden]).'</loc>',false)
            ->assertDontSee('<loc>'.route('front.cart').'</loc>',false);
        $this->get('/')->assertOk()->assertSee('class="header-icon-btn cart-btn"',false)
            ->assertSee('class="header-icon-btn dk-profile-orb"',false)->assertDontSee('aria-controls="dknQuick"',false);
    }

    private function owner():User
    {
        $rules=app(SalesRules::class);
        $u=(new User)->forceFill(['name'=>'Owner test','email'=>'owner-test@example.invalid','username'=>'owner-test','password'=>Hash::make('Local-test-password!'),'account_type'=>'admin','role_id'=>DB::table('roles')->where('code','owner')->value('id'),'status_id'=>$rules->id('accounts','active'),'email_verified_at'=>now(),'must_change_password'=>false]);
        $u->save();return $u;
    }
    private function ownerSession(User $u):void
    {
        $this->actingAs($u)->withSession(['dar.login.fingerprint'=>app(\App\Services\Shared\Auth\AccountStatus::class)->fingerprint($u)]);
    }

    public function test_legacy_contact_permissions_are_retired_without_erasing_assignments():void
    {
        $owner=$this->owner();$role=$owner->role_id;
        // Simulate an existing installation before the data migration.
        $id=DB::table('permissions')->insertGetId(['code'=>'support.view','name'=>'Legacy support','module'=>'support','is_active'=>true]);
        DB::table('role_permissions')->insert(['role_id'=>$role,'permission_id'=>$id]);
        $migration=require database_path('migrations/2026_12_18_235900_retire_legacy_contact_permissions.php');
        $migration->up();
        $this->assertDatabaseHas('permissions',['id'=>$id,'is_active'=>false]);
        $this->assertDatabaseHas('role_permissions',['role_id'=>$role,'permission_id'=>$id]);
        $this->assertNotContains('support.view',app(\App\Services\Admin\Auth\AdminAccess::class)->permissions($owner));
        $this->assertNotContains('support.view',app(\App\Services\Admin\Accounts\AccountManager::class)->roleCodes($role));
        $this->assertContains('chat.view',app(\App\Services\Admin\Auth\AdminAccess::class)->permissions($owner));
    }

    public function test_expiration_releases_real_reservations_and_preserves_protected_orders():void
    {
        $u=$this->customer('orders-test@example.invalid');
        $rules=app(SalesRules::class);$p=app(SalesPolicy::class);
        $cat=DB::table('categories')->insertGetId(['name'=>'Order test','slug'=>'order-test','status_id'=>$rules->id('categories','active'),'is_visible'=>true]);
        $product=DB::table('products')->insertGetId(['category_id'=>$cat,'name'=>'Stock test','slug'=>'stock-test','sku'=>'STOCK-TEST','description'=>'Test','cost_price'=>10,'selling_price'=>20,'status_id'=>$rules->id('products','active'),'is_visible'=>true,'published_at'=>now()]);
        $variant=DB::table('product_variants')->insertGetId(['product_id'=>$product,'color_id'=>DB::table('colors')->where('code','none')->value('id'),'size_id'=>DB::table('sizes')->where('code','none')->value('id'),'sku'=>'VAR-STOCK-TEST','stock_quantity'=>30,'cost_price'=>10,'selling_price'=>20,'is_active'=>true]);
        $offer=DB::table('offers')->insertGetId(['name'=>'Reserved discount','code'=>'EXPIRY-TEST','offer_type'=>'store','discount_type'=>'percent','discount_value'=>10,'starts_at'=>now()->subDay(),'ends_at'=>now()->addDays(4),'status_id'=>$rules->id('offers','active'),'is_visible'=>true]);
        $base=now()->startOfSecond();$this->travelTo($base);
        try {
            $make=function(string $suffix,$created,string $method='cash',string $payment='unpaid',string $state='review',?string $confirmed=null)use($u,$rules,$variant){
                $id=DB::table('orders')->insertGetId(['order_number'=>'DK-EXP-'.$suffix,'user_id'=>$u->id,'status_id'=>$rules->id('orders',$state),'payment_status_id'=>$rules->id('order_payment',$payment),'payment_method'=>$method,'currency_code'=>'YER','display_currency'=>'YER','subtotal'=>40,'grand_total'=>40,'idempotency_key'=>hash('sha256',$suffix),'delivery_method'=>'pickup','recipient_name'=>'Test','recipient_phone'=>'777123456','schedule_mode'=>'asap','confirmed_at'=>$confirmed,'created_at'=>$created,'updated_at'=>$created]);
                $item=DB::table('order_items')->insertGetId(['order_id'=>$id,'variant_id'=>$variant,'product_name'=>'Stock test','sku_snapshot'=>'VAR-STOCK-TEST','color_name'=>'None','size_name'=>'None','quantity'=>2,'unit_cost'=>10,'unit_price'=>20,'line_total'=>40]);
                DB::transaction(fn()=>$rules->reserve($variant,2,$item));
                return [$id,$item];
            };
            [$old,$oldItem]=$make('old',$base->copy()->subDays(2));
            $p->save(24,0);
            $created=$base->copy()->addSecond();
            [$eligible,$eligibleItem]=$make('eligible',$created);
            [$transfer,$transferItem]=$make('transfer',$created,'transfer','pending_review');
            [$paid,$paidItem]=$make('paid',$created,'cash','paid');
            [$confirmed,$confirmedItem]=$make('confirmed',$created,'cash','unpaid','confirmed',$created->toDateTimeString());
            [$recorded,$recordedItem]=$make('recorded',$created);
            DB::table('payments')->insert(['order_id'=>$recorded,'attempt_number'=>1,'method'=>'cash','status_id'=>$rules->id('payments','paid'),'amount'=>40,'currency_code'=>'YER','submitted_at'=>$created,'paid_at'=>$created]);
            DB::table('offer_redemptions')->insert(['offer_id'=>$offer,'user_id'=>$u->id,'order_id'=>$eligible,'status_id'=>$rules->id('offer_redemptions','reserved'),'redeemed_at'=>$created]);
            $this->assertSame(12,$rules->catalog->reserved($variant));
            $this->travelTo($base->copy()->addHours(25));
            $this->assertSame(1,app(OrderMaintenance::class)->expire());
            $this->assertDatabaseHas('orders',['id'=>$eligible,'status_id'=>$rules->id('orders','cancelled')]);
            $this->assertDatabaseHas('inventory_reservations',['order_item_id'=>$eligibleItem,'status_id'=>$rules->id('inventory_reservations','released')]);
            $this->assertDatabaseHas('offer_redemptions',['order_id'=>$eligible,'status_id'=>$rules->id('offer_redemptions','released')]);
            $this->assertDatabaseHas('order_status_history',['order_id'=>$eligible,'to_status_id'=>$rules->id('orders','cancelled'),'changed_by'=>null]);
            foreach([$oldItem,$transferItem,$paidItem,$confirmedItem,$recordedItem] as $item)$this->assertDatabaseHas('inventory_reservations',['order_item_id'=>$item,'status_id'=>$rules->id('inventory_reservations','reserved')]);
            $this->assertDatabaseHas('orders',['id'=>$transfer,'payment_status_id'=>$rules->id('order_payment','pending_review'),'status_id'=>$rules->id('orders','review')]);
            $this->assertDatabaseHas('orders',['id'=>$paid,'payment_status_id'=>$rules->id('order_payment','paid'),'status_id'=>$rules->id('orders','review')]);
            $this->assertDatabaseHas('orders',['id'=>$confirmed,'status_id'=>$rules->id('orders','confirmed')]);
            $this->assertSame(10,$rules->catalog->reserved($variant));
            $this->assertDatabaseHas('product_variants',['id'=>$variant,'stock_quantity'=>30]);
            $this->assertSame(0,app(OrderMaintenance::class)->expire());
        } finally {$this->travelBack();}
    }

    public function test_public_policy_and_seo_render_without_exposing_private_pages():void
    {
        app(SalesPolicy::class)->save(0,14);
        $this->get(route('front.info',['section'=>'returns']))->assertOk()
            ->assertSee('14 يومًا من التسليم')->assertSee('name="description"',false)
            ->assertSee('rel="canonical"',false)->assertSee('property="og:title"',false);
        $this->get('/')->assertOk()->assertSee('name="description"',false)->assertSee('rel="canonical"',false);
        $this->get(route('front.cart'))->assertOk()->assertSee('name="robots" content="noindex, nofollow"',false);
    }

    public function test_backup_admin_state_resolves_correct_service_and_limits_are_bounded():void
    {
        $owner=$this->owner();$this->ownerSession($owner);
        $this->getJson('/admin/backup-live/state')->assertOk()->assertJsonStructure(['records','health'=>['limitMiB','configuredLimitMiB','schedulerOnline']]);
        $m=\App\Services\Admin\System\BackupLimits::MIB;
        config(['dar_backup.max_payload_mib'=>500]);
        $this->assertSame(120*$m,\App\Services\Admin\System\BackupLimits::configuredBytes());
        $this->assertSame(10*$m,\App\Services\Admin\System\BackupLimits::effectiveBytes(128*$m,32*$m));
        $this->assertSame(120*$m,\App\Services\Admin\System\BackupLimits::effectiveBytes(2048*$m,64*$m));
        $this->assertEquals(256*$m,\App\Services\Admin\System\BackupLimits::memoryBytes('256M'));
        $this->assertNull(\App\Services\Admin\System\BackupLimits::memoryBytes('-1'));
    }

    public function test_small_backup_is_an_authenticated_encrypted_archive():void
    {
        // The project test runner normally has an APP_KEY; isolated storage prevents touching real backups.
        \Illuminate\Support\Facades\Storage::fake('local');
        $owner=$this->owner();
        $b=app(\App\Services\Admin\System\BackupService::class)->create('Isolated test',$owner);
        $encrypted=\Illuminate\Support\Facades\Storage::disk('local')->get($b->file_path);
        $this->assertSame($b->checksum,hash('sha256',$encrypted));
        $snapshot=json_decode(\Illuminate\Support\Facades\Crypt::decryptString($encrypted),true,512,JSON_THROW_ON_ERROR);
        $this->assertSame('dar-db-2',$snapshot['format']);
        $this->assertArrayHasKey('orders',$snapshot['data']);
        $this->assertArrayNotHasKey('sessions',$snapshot['data']);
        $this->assertArrayNotHasKey('verification_codes',$snapshot['data']);
        $this->assertArrayHasKey('media',$snapshot);
    }
}

