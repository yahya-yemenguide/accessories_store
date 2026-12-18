<?php
namespace Tests\Feature;

use App\Models\User;
use App\Http\Controllers\Admin\Dashboard\LiveDashboardController;
use App\Services\Front\Catalog\PricePreview;
use App\Services\Shared\Marketing\MarketingPublic;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class DarDynamicContentTest extends TestCase
{
    protected function setUp():void
    {
        parent::setUp();
        if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')$this->markTestSkipped('Requires isolated SQLite memory.');
        config(['cache.default'=>'array']);
        $this->artisan('migrate',['--force'=>true])->assertExitCode(0);
        $this->seed(\Database\Seeders\DarAlKurdiFoundationSeeder::class);
    }
    public function test_actual_category_destination_and_navigation_order():void
    {
        $rules=app(SalesRules::class);
        $id=DB::table('categories')->insertGetId(['name'=>'أقراط جديدة','slug'=>'new-earrings','status_id'=>$rules->id('categories','active'),'is_visible'=>true]);
        $this->assertSame('قسم: أقراط جديدة',MarketingPublic::destinations()['category:'.$id]);
        $this->assertSame(route('front.products',['category'=>$id]),MarketingPublic::link('category:'.$id));
        DB::table('categories')->where('id',$id)->update(['is_visible'=>false]);
        $this->assertArrayNotHasKey('category:'.$id,MarketingPublic::destinations());
        $this->assertSame(route('front.products'),MarketingPublic::link('category:'.$id));
        DB::table('store_settings')->updateOrInsert(['setting_key'=>'marketing.navigation'],['setting_group'=>'marketing','setting_value'=>json_encode(['items'=>['best','home','new']]),'value_type'=>'json','is_public'=>true,'label'=>'Navigation']);
        $this->assertSame(['home'],MarketingPublic::navigation());
    }
    public function test_empty_home_omits_sections_and_navigation_but_keeps_contact():void
    {
        $this->get('/')->assertOk()
            ->assertSee('class="front-main dar-home dar-home--catalog-empty"',false)
            ->assertSee('id="ysHero"',false)
            ->assertSee('id="darWhyChoose"',false)
            ->assertSee('id="darFooter"',false)
            ->assertSee('data-front-home-css="balanced-home.css"',false)
            ->assertDontSee('id="luxuryCategories"',false)
            ->assertDontSee('id="featuredProducts"',false)
            ->assertDontSee('id="akBestSellers"',false)
            ->assertDontSee('id="akOffers"',false)
            ->assertDontSee('data-nav-section="featuredProducts"',false)
            ->assertDontSee('data-nav-section="akBestSellers"',false)
            ->assertDontSee('data-nav-section="akOffers"',false)
            ->assertSee('id="darContact"',false)
            ->assertSee('data-nav-section="darContact"',false)
            ->assertDontSee('class="ys-hero__eyebrow"',false);
    }
    public function test_empty_catalog_keeps_contact_cards_and_replaces_form_with_chat():void
    {
        DB::table('store_settings')->updateOrInsert(
            ['setting_key'=>'marketing.contact'],
            ['setting_group'=>'marketing','setting_value'=>json_encode(['visible'=>true]),
             'value_type'=>'json','is_public'=>true,'label'=>'Contact']
        );
        $this->get('/')->assertOk()
            ->assertSee('class="dkc__info"',false)
            ->assertSee('dkc__contact-card--phone',false)
            ->assertSee('dkc__contact-card--wa',false)
            ->assertSee('dkc__contact-card--email',false)
            ->assertSee('dkc__contact-card--hours',false)
            ->assertSee('class="dkc__card-action dkc__card-action--disabled" disabled',false)
            ->assertDontSee('href="tel:"',false)
            ->assertDontSee('href="https://wa.me/"',false)
            ->assertDontSee('href="mailto:"',false)
            ->assertDontSee('id="dkcMessageForm"',false)
            ->assertSee(route('front.customer.panel',['section'=>'chat']),false)
            ->assertSee('سجلي الدخول للمحادثة');
    }

    public function test_guest_cannot_send_chat_or_use_retired_contact_endpoints():void
    {
        $tickets=DB::table('support_tickets')->count();
        $messages=DB::table('messages')->count();
        $this->getJson('/customer/chat/state')->assertUnauthorized();
        $this->postJson('/customer/chat/action',['action'=>'send','text'=>'Guest'])->assertUnauthorized();
        $this->postJson('/contact',['subject'=>'Old','message'=>'Guest'])->assertNotFound();
        $this->postJson('/customer/settings/support',['subject'=>'Old','message'=>'Guest'])->assertNotFound();
        $this->assertSame($tickets,DB::table('support_tickets')->count());
        $this->assertSame($messages,DB::table('messages')->count());
        $this->get(route('front.customer.panel',['section'=>'chat']))
            ->assertRedirect(route('front.account'))
            ->assertSessionHas('dar.login.intended',['area'=>'customer','section'=>'chat']);
    }

    public function test_configured_contact_links_return_without_hiding_other_cards():void
    {
        DB::table('store_settings')->updateOrInsert(
            ['setting_key'=>'marketing.contact'],
            ['setting_group'=>'marketing','setting_value'=>json_encode([
                'visible'=>true,'phone'=>'777123456','email'=>'store@example.invalid',
                'whatsapp'=>'+967 777 123 456'
            ]),'value_type'=>'json','is_public'=>true,'label'=>'Contact']
        );
        $this->get('/')->assertOk()
            ->assertSee('href="tel:777123456"',false)
            ->assertSee('href="https://wa.me/967777123456"',false)
            ->assertSee('href="mailto:store@example.invalid"',false)
            ->assertSee('dkc__contact-card--hours',false)
            ->assertDontSee('id="dkcMessageForm"',false)
            ->assertSee(route('front.customer.panel',['section'=>'chat']),false);
    }

    public function test_visible_hero_without_configured_slides_uses_default_banner():void
    {
        DB::table('store_settings')->updateOrInsert(
            ['setting_key'=>'marketing.hero'],
            ['setting_group'=>'marketing','setting_value'=>json_encode(['visible'=>true,'items'=>[]]),
             'value_type'=>'json','is_public'=>true,'label'=>'Hero']
        );
        $this->get('/')->assertOk()
            ->assertSee('id="ysHero"',false)
            ->assertSee('hero-1-desktop.webp',false);
    }
    public function test_availability_shows_real_sections_without_reordering_navigation():void
    {
        MarketingPublic::rememberAvailability([['id'=>1,'name'=>'Category']],[['id'=>1,'fresh'=>true,'sold'=>2]],[['id'=>1]]);
        $this->assertSame(['home','categories','new','best','offers','contact'],MarketingPublic::navigation());
        $this->assertTrue(MarketingPublic::destinationAvailable('category:1'));
        $this->assertFalse(MarketingPublic::destinationAvailable('category:2'));
        MarketingPublic::rememberAvailability([['id'=>1,'name'=>'Category']],[['id'=>1,'fresh'=>false,'sold'=>0]],[]);
        $this->assertSame(['home','categories','contact'],MarketingPublic::navigation());
    }
    public function test_newest_home_uses_publish_date_not_featured_flag():void
    {
        $rules=app(SalesRules::class);
        $cat=DB::table('categories')->insertGetId(['name'=>'Category','slug'=>'category','status_id'=>$rules->id('categories','active'),'is_visible'=>true]);
        foreach([['Recently published',2,false],['Older featured',10,true],['Too old',40,true]] as $i=>[$name,$days,$featured]){
            DB::table('products')->insert(['category_id'=>$cat,'name'=>$name,'slug'=>'test-'.$i,'sku'=>'TEST-'.$i,'description'=>'Product','cost_price'=>10,'selling_price'=>20,'status_id'=>$rules->id('products','active'),'is_visible'=>true,'is_featured'=>$featured,'published_at'=>now()->subDays($days),'created_at'=>now()->subDays($days)]);
        }
        $this->get('/')->assertOk()->assertViewHas('featured',fn($items)=>array_column($items,'name')===['Recently published','Older featured'])->assertSee('class="front-main dar-home"',false)
            ->assertDontSee('class="front-main dar-home dar-home--catalog-empty"',false)
            ->assertSee('id="luxuryCategories"',false)->assertSee('id="featuredProducts"',false)->assertDontSee('id="akBestSellers"',false);
    }
    public function test_price_preview_matches_real_single_unit_offer_without_coupon():void
    {
        $rules=app(SalesRules::class);
        $base=['offer_type'=>'store','discount_type'=>'percent','discount_value'=>20,'starts_at'=>now()->subDay(),'ends_at'=>now()->addDay(),'status_id'=>$rules->id('offers','active'),'is_visible'=>true];
        DB::table('offers')->insert($base+['name'=>'Active','code'=>'Active']);
        DB::table('offers')->insert(array_replace($base,['name'=>'Coupon','code'=>'Coupon','offer_type'=>'coupon','coupon_code'=>'SAVE','discount_value'=>80]));
        DB::table('offers')->insert(array_replace($base,['name'=>'Minimum','code'=>'Minimum','offer_type'=>'minimum','minimum_order'=>5000,'discount_value'=>90]));
        $p=['id'=>1,'cat'=>1,'price'=>1000,'variants'=>[['id'=>1,'price'=>1000,'available'=>1],['id'=>2,'price'=>2000,'available'=>0]]];
        $actual=app(PricePreview::class)->products([$p])[0];
        $this->assertSame(800.0,$actual['display_price']);
        $this->assertSame(1000,$actual['original_price']);
        $this->assertTrue($actual['has_offer']);
        $this->assertSame(0,$actual['variants'][1]['original_price']);
        DB::table('offers')->where('code','Active')->update(['ends_at'=>now()->subMinute()]);
        $this->assertFalse(app(PricePreview::class)->products([$p])[0]['has_offer']);
    }
    public function test_notice_pagination_and_mark_all_cover_history():void
    {
        $rules=app(SalesRules::class);
        $role=DB::table('roles')->where('code','owner')->value('id');
        $u=(new User)->forceFill(['id'=>841,'name'=>'Test','account_type'=>'admin','role_id'=>$role,'status_id'=>$rules->id('accounts','active'),'email_verified_at'=>now(),'must_change_password'=>false]);
        // Old tickets and notices stay in storage, but are not surfaced.
        DB::table('support_tickets')->insert(['ticket_number'=>'T-legacy','sender_name'=>'Customer','ticket_type'=>'contact','subject'=>'Old ticket','message'=>'Archived question','status_id'=>$rules->id('support_tickets','new'),'created_at'=>now()]);
        $legacyId=(string)\Illuminate\Support\Str::uuid();
        $insertNotice=function(string $id,string $source,$date)use($u){
            DB::table('notifications')->insert(['id'=>$id,'type'=>'dar-admin','notifiable_type'=>User::class,'notifiable_id'=>$u->id,'data'=>json_encode(['category'=>'messages','title'=>'Message','body'=>'Example','source'=>$source]),'created_at'=>$date,'updated_at'=>$date]);
        };
        for($i=1;$i<=325;$i++)$insertNotice((string)\Illuminate\Support\Str::uuid(),'chat-'.$i,now()->subMinutes(326-$i));
        $insertNotice($legacyId,'support-1',now());
        $c=app(LiveDashboardController::class);
        $request=Request::create('/','GET',['page'=>11,'filter'=>'messages']);
        $request->setUserResolver(fn()=>$u);
        $state=$c->notifications($request);
        $this->assertSame(325,$state['total']);
        $this->assertSame(325,$state['unread']);
        $this->assertCount(25,$state['items']);
        $this->assertCount(4,$state['preview']['items']);
        $read=Request::create('/','POST',['all'=>true]);$read->setUserResolver(fn()=>$u);
        $c->read($read);
        $this->assertSame(0,$c->notifications($request)['unread']);
        $this->assertDatabaseHas('support_tickets',['ticket_number'=>'T-legacy']);
        $this->assertDatabaseHas('notifications',['id'=>$legacyId,'read_at'=>null]);
    }
}

