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
}
