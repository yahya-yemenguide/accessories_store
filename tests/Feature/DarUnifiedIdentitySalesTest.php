<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\Sales\SalesReports;
use App\Services\Shared\Auth\{AccountService,AccountStatus};
use App\Services\Shared\Sales\SalesRules;
use App\Services\Shared\System\StoreIdentity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB,Hash,Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

final class DarUnifiedIdentitySalesTest extends TestCase
{
    private SalesRules $rules;

    protected function setUp():void
    {
        parent::setUp();
        $sqlite=config('database.default')==='sqlite'&&config('database.connections.sqlite.database')===':memory:'
            &&empty(config('database.connections.sqlite.url'));
        // MySQL is only destructive in the dedicated disposable CI database.
        $mysql=config('database.default')==='mysql'&&config('database.connections.mysql.database')==='dar_ci_test'
            &&config('database.connections.mysql.host')==='127.0.0.1'&&getenv('DAR_MYSQL_CI')==='1'
            &&empty(config('database.connections.mysql.url'));
        if(!app()->environment('testing')||(!$sqlite&&!$mysql))$this->markTestSkipped('Requires isolated SQLite memory or the disposable CI MySQL database.');
        config(['cache.default'=>'array','session.driver'=>'array']);
        $this->artisan($mysql?'migrate:fresh':'migrate',['--force'=>true])->assertExitCode(0);
        $this->seed(\Database\Seeders\DarAlKurdiFoundationSeeder::class);
        Storage::fake('local');
        $this->rules=app(SalesRules::class);
    }

    private function owner():User
    {
        return $this->staff((int)DB::table('roles')->where('code','owner')->value('id'),'owner','admin');
    }
    private function staff(int $role,string $suffix,string $type='employee'):User
    {
        $u=(new User)->forceFill(['name'=>'Test staff','email'=>$suffix.'@example.invalid','username'=>$suffix,
            'password'=>Hash::make('Local-only-test!'),'account_type'=>$type,'role_id'=>$role,
            'status_id'=>$this->rules->id('accounts','active'),'email_verified_at'=>now(),'must_change_password'=>false]);
        $u->save();return $u;
    }
    private function login(User $u):void
    {
        $this->actingAs($u)->withSession(['dar.login.fingerprint'=>app(AccountStatus::class)->fingerprint($u)]);
    }
    private function product(string $key,int $category,int $stock=5,int $limit=0):array
    {
        $id=DB::table('products')->insertGetId(['category_id'=>$category,'name'=>$key,'slug'=>strtolower($key),'sku'=>$key,'description'=>'Integration test product '.$key,
            'cost_price'=>10,'selling_price'=>20,'low_stock_threshold'=>$limit,'status_id'=>$this->rules->id('products','active'),'is_visible'=>true,'published_at'=>now(),'created_at'=>now()]);
        $v=DB::table('product_variants')->insertGetId(['product_id'=>$id,'color_id'=>DB::table('colors')->where('code','none')->value('id'),
            'size_id'=>DB::table('sizes')->where('code','none')->value('id'),'sku'=>'V-'.$key,'stock_quantity'=>$stock,
            'cost_price'=>10,'selling_price'=>20,'is_active'=>true,'created_at'=>now()]);
        return [$id,$v];
    }
    private function category():int
    {
        return DB::table('categories')->insertGetId(['name'=>'Test category','slug'=>'test-category','status_id'=>$this->rules->id('categories','active'),'is_visible'=>true]);
    }

    public function test_identity_save_updates_public_admin_mail_and_manifest():void
    {
        $owner=$this->owner();$this->login($owner);
        $this->rules->put('marketing.why',['title'=>'لماذا تختارين دار الكردي؟','visible'=>false,'items'=>[]],$owner,'Why','json');
        $png='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAYAAABytg0kAAAAFElEQVR4nGMUMgn7z8DAwMDEAAUAF6QBnxiXbewAAAAASUVORK5CYII=';
        $saved=$this->postJson('/admin/system-live/identity',['name'=>'منصة نجمة الاختبار','subtitle'=>'للذوق','tagline'=>'عبارة اختبار متغيرة','logo'=>$png])
            ->assertOk()->assertJsonPath('data.name','منصة نجمة الاختبار')->json('data');
        $this->assertStringContainsString('/dar-media/',$saved['mark']);
        $this->assertSame($saved['mark'],$saved['icon']);
        $this->assertSame('لماذا تختارين منصة نجمة الاختبار؟',$this->rules->setting('marketing.why')['title']);
        $this->get('/admin/dashboard')->assertOk()->assertSee('منصة نجمة الاختبار')->assertSee($saved['mark'],false);
        $this->get('/information/about')->assertOk()->assertSee('عبارة اختبار متغيرة')->assertSee($saved['mark'],false);
        $this->getJson('/store-manifest.webmanifest')->assertOk()->assertJsonPath('name','منصة نجمة الاختبار للذوق')
            ->assertJsonPath('short_name','منصة نجمة الاختبار');
        $this->get(route('front.identity.icon',['size'=>192]))->assertOk()->assertHeader('Content-Type','image/png');
        $this->assertStringContainsString('منصة نجمة الاختبار',view('emails.auth.welcome',['name'=>'Test'])->render());
        $this->app['auth']->guard()->logout();
        $this->get('/cart')->assertOk()->assertSee('منصة نجمة الاختبار')->assertSee($saved['mark'],false);
    }

    public function test_existing_product_review_replies_follow_identity_changes():void
    {
        $owner=$this->owner();
        $role=DB::table('roles')->insertGetId(['name'=>'Review employee','code'=>'review-employee','status_id'=>$this->rules->id('roles','active')]);
        $employee=$this->staff($role,'employee');
        $customer=app(AccountService::class)->newCustomer('Customer name','review@example.invalid',Hash::make('Local-only-test!'));
        [$product]=$this->product('REVIEW',$this->category());
        $published=$this->rules->id('reviews','published');
        $root=DB::table('reviews')->insertGetId([
            'user_id'=>$customer->id,'product_id'=>$product,'review_type'=>'product',
            'rating'=>5,'body'=>'Customer review','status_id'=>$published,'created_at'=>now(),
        ]);
        foreach([$owner,$employee,$customer] as $author){
            DB::table('reviews')->insert([
                'user_id'=>$author->id,'product_id'=>$product,'parent_id'=>$root,'review_type'=>'reply',
                'body'=>'Existing reply','status_id'=>$published,'created_at'=>now(),
            ]);
        }

        $this->login($owner);
        foreach(['المتجر الأول','المتجر الثاني'] as $name){
            $this->postJson('/admin/system-live/identity',['name'=>$name])
                ->assertOk()->assertJsonPath('data.name',$name);

            $this->getJson('/products/'.$product.'/reviews')
                ->assertOk()->assertJsonPath('items.0.name',$customer->name);
            $this->getJson('/products/'.$product.'/reviews?parent='.$root)
                ->assertOk()
                ->assertJsonCount(3,'items')
                ->assertJsonPath('items.0.name',$name)->assertJsonPath('items.0.staff',true)
                ->assertJsonPath('items.1.name',$name)->assertJsonPath('items.1.staff',true)
                ->assertJsonPath('items.2.name',$customer->name)->assertJsonPath('items.2.staff',false);
        }
        $this->assertDatabaseHas('reviews',['id'=>$root,'body'=>'Customer review','user_id'=>$customer->id]);
    }

    public function test_dashboard_hides_financial_data_and_resolves_stock_threshold_and_goal():void
    {
        $owner=$this->owner();$cat=$this->category();$this->product('LOW',$cat,2,4);
        $this->login($owner);
        $this->postJson('/admin/dashboard-live/goal',['period'=>'month','target'=>'1234.50'])->assertOk();
        $this->getJson('/admin/dashboard-live/data?period=month')->assertOk()->assertJsonPath('kpis.stock',1)
            ->assertJsonPath('target',1234.5);
        $limited=DB::table('roles')->insertGetId(['name'=>'Limited','code'=>'limited-dashboard','status_id'=>$this->rules->id('roles','active')]);
        DB::table('role_permissions')->insert(['role_id'=>$limited,'permission_id'=>DB::table('permissions')->where('code','dashboard.view')->value('id')]);
        $staff=$this->staff($limited,'limited');$this->login($staff);
        $data=$this->getJson('/admin/dashboard-live/data?period=month')->assertOk()->json();
        $this->assertArrayNotHasKey('sales',$data['kpis']);$this->assertArrayNotHasKey('profit',$data['kpis']);
        $this->assertSame([],$data['sales']);$this->assertSame([],$data['products']);$this->assertNull($data['target']);
        $this->postJson('/admin/dashboard-live/goal',['period'=>'month','target'=>1])->assertForbidden();
    }

    public function test_client_checkout_requires_configured_area_and_recovers_only_own_order():void
    {
        $owner=$this->owner();
        $customer=app(AccountService::class)->newCustomer('Customer','area-customer@example.invalid',Hash::make('Local-only-test!'));
        $other=app(AccountService::class)->newCustomer('Other','area-other@example.invalid',Hash::make('Local-only-test!'));
        $this->rules->put('delivery.enabled',true,$owner,'Delivery','boolean');
        $this->rules->put('delivery.flat_fee',null,$owner,'Fee','json');
        $this->rules->put('payment.cash_enabled',true,$owner,'Cash','boolean');
        $region=DB::table('delivery_regions')->insertGetId(['name'=>'Test region','code'=>'test-client-area','delivery_fee'=>500,'is_active'=>true]);
        $area=DB::table('delivery_areas')->insertGetId(['region_id'=>$region,'name'=>'Test area','delivery_fee'=>800,'is_active'=>true]);
        [$product,$variant]=$this->product('AREAPRODUCT',$this->category());
        $this->login($customer);
        $this->getJson('/products/'.$product.'/cart-options')->assertOk()->assertJsonPath('variants.0.id',$variant)->assertJsonPath('variants.0.available',5);
        $this->getJson('/products/99999999/cart-options')->assertNotFound();
        $this->get('/cart?add='.$product)->assertOk()->assertSee('AREAPRODUCT')->assertSee('dcAddForm');
        $this->get('/customer/panel')->assertOk()->assertSee('data-dk-stat="orders"',false)->assertSee('data-dkov-count="0"',false);
        $this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>1])->assertOk()->assertJsonPath('summary.total','20.00');
        $this->postJson('/checkout/quote',['deliveryMethod'=>'delivery','governorate'=>$region,'area'=>$area])->assertOk()->assertJsonPath('fee','800.00')->assertJsonPath('total','820.00');
        $data=['key'=>(string)Str::uuid(),'deliveryMethod'=>'delivery','recipient_name'=>'Customer','recipient_phone'=>'777123456','governorate'=>$region,'city'=>'City','district'=>'District','scheduleMode'=>'asap','payMode'=>'cash','expected_total'=>820];
        $this->postJson('/checkout',$data)->assertUnprocessable()->assertJsonValidationErrors('area');
        $this->assertSame(0,DB::table('orders')->count());
        $data['area']=$area;$redirect=$this->postJson('/checkout',$data)->assertCreated()->json('redirect');
        $this->postJson('/checkout/recovery',['key'=>$data['key']])->assertOk()->assertJsonPath('redirect',$redirect);
        $this->postJson('/checkout',$data)->assertCreated()->assertJsonPath('redirect',$redirect);
        $this->assertSame(1,DB::table('orders')->count());
        $this->assertDatabaseHas('orders',['area_id'=>$area,'delivery_fee'=>800]);
        $reference=DB::table('orders')->where('user_id',$customer->id)->value('order_number');
        $this->get('/customer/panel/overview')->assertOk()->assertSee('<strong dir="ltr">'.$reference.'</strong>',false)->assertSee('data-dk-stat="orders" data-dkov-count="1"',false);
        $orderId=(int)DB::table('orders')->where('order_number',$reference)->value('id');
        $this->assertSame((string)$orderId,$reference);
        $this->assertMatchesRegularExpression('/^[1-9][0-9]*$/',$reference);
        $this->assertSame(0,DB::table('invoices')->where('order_id',$orderId)->count());
        $this->getJson('/customer/orders/'.$orderId.'/state')->assertOk()->assertJsonPath('order.reference',$reference);
        $this->get('/customer/orders/'.$orderId.'/report')->assertOk()->assertSee($reference)->assertSee('AREAPRODUCT')->assertSee('تقرير تفاصيل الطلب')->assertSee('طباعة / حفظ PDF')->assertHeader('X-Robots-Tag','noindex, nofollow');
        $this->login($other);
        $this->get('/customer/orders/'.$orderId.'/report')->assertNotFound();
        $this->getJson('/customer/orders/'.$orderId.'/state')->assertNotFound();
        $this->get('/customer/panel/overview')->assertOk()->assertSee('data-dk-stat="orders" data-dkov-count="0"',false)->assertDontSee('<strong dir="ltr">'.$reference.'</strong>',false);
        $this->postJson('/checkout/recovery',['key'=>$data['key']])->assertOk()->assertJsonPath('redirect',null);
        // The same database sequence applies to a different customer.
        $this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>1])->assertOk();
        $nextData=$data;$nextData['key']=(string)Str::uuid();
        $this->postJson('/checkout',$nextData)->assertCreated();
        $next=DB::table('orders')->where('user_id',$other->id)->first();
        $this->assertGreaterThan($orderId,(int)$next->id);
        $this->assertSame((string)$next->id,$next->order_number);
        $this->assertDatabaseHas('orders',['id'=>$orderId,'order_number'=>$reference]);

    }

    public function test_wallet_activation_and_explicit_payment_switch_are_consistent():void
    {
        $owner=$this->owner();
        $rules=$this->rules;
        $this->assertFalse($rules->choices()['transfer']);
        $wallet=DB::table('wallets')->insertGetId(['name'=>'Test wallet','code'=>'test-wallet','is_active'=>true,'sort_order'=>0,'created_at'=>now()]);
        $account=DB::table('wallet_accounts')->insertGetId(['wallet_id'=>$wallet,'account_name'=>'Recipient','account_number'=>'123456789','is_active'=>true,'sort_order'=>0,'created_at'=>now()]);
        $this->assertTrue($rules->choices()['transfer']);
        $rules->put('payment.transfer_enabled',false,$owner,'Transfer','boolean');
        $this->assertFalse($rules->choices()['transfer']);
        $rules->put('payment.transfer_enabled',true,$owner,'Transfer','boolean');
        $this->assertTrue($rules->choices()['transfer']);
        DB::table('wallet_accounts')->where('id',$account)->update(['is_active'=>false]);
        $this->assertFalse($rules->choices()['transfer']);
        DB::table('wallet_accounts')->where('id',$account)->update(['is_active'=>true]);
        DB::table('wallets')->where('id',$wallet)->update(['is_active'=>false]);
        $this->assertFalse($rules->choices()['transfer']);
    }

    public function test_cash_checkout_delivery_return_and_refund_use_actual_event_dates():void
    {
        $day=Carbon::parse('2026-12-01 10:00:00','Asia/Aden')->setTimezone(config('app.timezone'));
        $this->travelTo($day);
        try{
            $owner=$this->owner();$customer=app(AccountService::class)->newCustomer('Customer','customer@example.invalid',Hash::make('Local-only-test!'));
            $this->rules->put('pickup.enabled',true,$owner,'Pickup','boolean');
            $this->rules->put('pickup.location','Test store',$owner,'Pickup','string');
            $this->rules->put('payment.cash_enabled',true,$owner,'Cash','boolean');
            [$product,$variant]=$this->product('SOLD',$this->category(),5);
            $this->login($customer);
            $this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>2])->assertOk();
            $data=['key'=>(string)Str::uuid(),'deliveryMethod'=>'pickup','recipient_name'=>'Customer','recipient_phone'=>'777123456',
                'scheduleMode'=>'asap','payMode'=>'cash','expected_total'=>40];
            $this->postJson('/checkout',$data)->assertCreated();
            $this->postJson('/checkout',$data)->assertCreated();
            $this->assertSame(1,DB::table('orders')->count());$order=(int)DB::table('orders')->value('id');
            $this->assertSame(2,$this->rules->catalog->reserved($variant));

            $this->travelTo($day->copy()->addDay());$this->login($owner);
            $url='/admin/sales-management/orders/'.$order;
            for($i=0;$i<3;$i++)$this->postJson($url,['op'=>'advance'])->assertOk();
            $this->postJson($url,['op'=>'cash'])->assertOk();
            $this->postJson($url,['op'=>'advance'])->assertOk();
            $this->assertDatabaseHas('product_variants',['id'=>$variant,'stock_quantity'=>3]);
            $this->assertDatabaseHas('invoices',['order_id'=>$order,'invoice_type'=>'sale']);
            $reports=app(SalesReports::class);
            $this->assertEquals(0,$reports->data('2026-12-01','2026-12-01')['finance']['sales']);
            $finance=$reports->data('2026-12-02','2026-12-02')['finance'];
            $this->assertEquals(40,$finance['sales']);$this->assertEquals(40,$finance['paid']);
            $this->assertSame(2,$this->rules->catalog->soldCounts([$product])[$product]);

            $this->travelTo($day->copy()->addDays(2));$this->login($customer);
            $item=(int)DB::table('order_items')->where('order_id',$order)->value('id');
            $this->postJson('/customer/orders/'.$order.'/return',['item_id'=>$item,'type'=>'return','quantity'=>1,'reason'=>'Test return'])->assertOk();
            $rid=(int)DB::table('return_requests')->value('id');$this->login($owner);
            foreach(['accept','receive','complete'] as $step)$this->postJson($url,['op'=>'return_step','related'=>$rid,'step'=>$step,'condition'=>'good','restock'=>1])->assertOk();
            $this->assertSame(1,$this->rules->catalog->soldCounts([$product])[$product]);
            $this->assertDatabaseHas('product_variants',['id'=>$variant,'stock_quantity'=>4]);
            $refund=(int)DB::table('refunds')->value('id');
            $this->postJson($url,['op'=>'refund','related'=>$refund,'reference'=>'TEST-REFUND'])->assertOk();
            $f=$reports->data('2026-12-03','2026-12-03')['finance'];
            $this->assertEquals(-20,$f['sales']);$this->assertEquals(20,$f['refund']);$this->assertEquals(-10,$f['profit']);
        }finally{$this->travelBack();}
    }
    public function test_transfer_approval_and_exchange_move_net_sales_to_replacement():void
    {
        $owner=$this->owner();
        $customer=app(AccountService::class)->newCustomer('Customer','transfer@example.invalid',Hash::make('Local-only-test!'));
        $this->rules->put('pickup.enabled',true,$owner,'Pickup','boolean');
        $this->rules->put('pickup.location','Test store',$owner,'Pickup','string');
        $this->rules->put('payment.transfer_enabled',true,$owner,'Transfer','boolean');
        $wallet=DB::table('wallets')->insertGetId(['name'=>'Test wallet','code'=>'test-wallet','is_active'=>true]);
        $account=DB::table('wallet_accounts')->insertGetId(['wallet_id'=>$wallet,'account_name'=>'Test account','account_number'=>'123456789','is_active'=>true]);
        $category=$this->category();
        [$old,$variant]=$this->product('ORIGINAL',$category);
        [$replacement,$replacementVariant]=$this->product('REPLACEMENT',$category);
        $this->login($customer);
        $this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>1])->assertOk();
        $this->post('/checkout',['key'=>(string)Str::uuid(),'deliveryMethod'=>'pickup','recipient_name'=>'Customer','recipient_phone'=>'777123456',
            'scheduleMode'=>'asap','payMode'=>'transfer','wallet'=>$account,'transferReference'=>'TEST-TRANSFER','transferConfirmed'=>'1',
            'paymentProof'=>\Illuminate\Http\UploadedFile::fake()->image('proof.png',10,10),'expected_total'=>20],['Accept'=>'application/json'])->assertCreated();
        $order=(int)DB::table('orders')->value('id');$payment=(int)DB::table('payments')->value('id');
        $this->login($owner);$url='/admin/sales-management/orders/'.$order;
        $this->postJson($url,['op'=>'advance'])->assertStatus(422);
        $this->postJson($url,['op'=>'approve','related'=>$payment])->assertOk();
        for($i=0;$i<4;$i++)$this->postJson($url,['op'=>'advance'])->assertOk();
        $item=(int)DB::table('order_items')->where('order_id',$order)->value('id');
        $this->login($customer);
        $this->postJson('/customer/orders/'.$order.'/return',['item_id'=>$item,'type'=>'exchange','quantity'=>1,'replacement'=>$replacementVariant,'reason'=>'Test exchange'])->assertOk();
        $rid=(int)DB::table('return_requests')->value('id');$this->login($owner);
        foreach(['accept','receive','complete'] as $step)$this->postJson($url,['op'=>'return_step','related'=>$rid,'step'=>$step,'condition'=>'good','restock'=>1])->assertOk();
        $sold=$this->rules->catalog->soldCounts([$old,$replacement]);
        $this->assertSame(0,$sold[$old]);$this->assertSame(1,$sold[$replacement]);
        $this->assertDatabaseHas('product_variants',['id'=>$variant,'stock_quantity'=>5]);
        $this->assertDatabaseHas('product_variants',['id'=>$replacementVariant,'stock_quantity'=>4]);
        $this->assertSame(0,DB::table('refunds')->count());
        $this->assertEquals($replacement,app(SalesReports::class)->data(now('Asia/Aden')->toDateString(),now('Asia/Aden')->toDateString())['products'][0]['id']);
    }

}


