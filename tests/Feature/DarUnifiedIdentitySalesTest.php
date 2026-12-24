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
        $data=['key'=>(string)Str::uuid(),'deliveryMethod'=>'delivery','recipient_name'=>'Forged name','recipient_phone'=>'711111111','governorate'=>$region,'city'=>'City','district'=>'District','street'=>'Street','scheduleMode'=>'asap','payMode'=>'cash','expected_total'=>820,'saveAddress'=>false];
        $this->get('/checkout')->assertOk()->assertSee('أكملي بيانات ملفكِ الشخصي أولًا')->assertDontSee('name="recipient_name"',false);
        $this->postJson('/checkout',$data)->assertUnprocessable()->assertJsonValidationErrors('profile');
        $this->assertDatabaseCount('customer_addresses',0);
        $this->postJson('/customer/profile/save',['name'=>'Customer','phone'=>'777123456'])->assertOk();
        $this->login($customer->fresh());
        $this->get('/checkout')->assertOk()->assertSee('إتمام الطلب')->assertDontSee('name="recipient_name"',false)->assertDontSee('name="recipient_phone"',false)->assertDontSee('name="saveAddress"',false);
        $incomplete=$data;$incomplete['street']='';$incomplete['area']=$area;
        $this->postJson('/checkout',$incomplete)->assertUnprocessable()->assertJsonValidationErrors('street');
        $this->postJson('/checkout',$data)->assertUnprocessable()->assertJsonValidationErrors('area');
        $this->assertSame(0,DB::table('orders')->count());
        $data['area']=$area;$redirect=$this->postJson('/checkout',$data)->assertCreated()->json('redirect');
        $this->postJson('/checkout/recovery',['key'=>$data['key']])->assertOk()->assertJsonPath('redirect',$redirect);
        $this->postJson('/checkout',$data)->assertCreated()->assertJsonPath('redirect',$redirect);
        $this->assertSame(1,DB::table('orders')->count());
        $this->assertDatabaseHas('orders',['area_id'=>$area,'delivery_fee'=>800,'recipient_name'=>'Customer','recipient_phone'=>'+967777123456']);
        $address=DB::table('customer_addresses')->where('user_id',$customer->id)->first();
        $this->assertNotNull($address);$this->assertTrue((bool)$address->is_default);
        $this->assertSame('Street',$address->street);
        $this->assertDatabaseHas('orders',['user_id'=>$customer->id,'customer_address_id'=>$address->id]);
        $this->getJson('/customer/profile/state')->assertOk()->assertJsonPath('profile.addresses.0.id',(int)$address->id);
        $reference=DB::table('orders')->where('user_id',$customer->id)->value('order_number');
        $this->get('/customer/panel/overview')->assertOk()->assertSee('<strong dir="ltr">'.$reference.'</strong>',false)->assertSee('data-dk-stat="orders" data-dkov-count="1"',false);
        $orderId=(int)DB::table('orders')->where('order_number',$reference)->value('id');
        $this->assertSame((string)$orderId,$reference);
        $this->assertMatchesRegularExpression('/^[1-9][0-9]*$/',$reference);
        $this->assertSame(0,DB::table('invoices')->where('order_id',$orderId)->count());
        $this->getJson('/customer/orders/'.$orderId.'/state')->assertOk()->assertJsonPath('order.reference',$reference);
        $this->get('/customer/orders/'.$orderId.'/report')->assertOk()->assertSee($reference)->assertSee('AREAPRODUCT')->assertSee('تقرير تفاصيل الطلب')->assertSee('طباعة / حفظ PDF')->assertHeader('X-Robots-Tag','noindex, nofollow');
        $other->forceFill(['phone'=>'+967733333333'])->save();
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
        // A second order with the same address does not create another address.
        $this->login($customer->fresh());$this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>1])->assertOk();
        $again=$data;$again['key']=(string)Str::uuid();
        $this->postJson('/checkout',$again)->assertCreated();
        $this->assertSame(1,DB::table('customer_addresses')->where('user_id',$customer->id)->count());
        $this->assertSame(2,DB::table('orders')->where('user_id',$customer->id)->where('customer_address_id',$address->id)->count());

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
            $owner=$this->owner();$customer=app(AccountService::class)->newCustomer('Customer','customer@example.invalid',Hash::make('Local-only-test!'));$customer->forceFill(['phone'=>'+967777123456'])->save();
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
    public function test_transfer_can_be_resubmitted_without_reference_but_review_detects_duplicate_real_reference():void
    {
        $owner=$this->owner();
        $customer=app(AccountService::class)->newCustomer('Customer','proof-retry@example.invalid',Hash::make('Local-only-test!'));
        $customer->forceFill(['phone'=>'+967777123456'])->save();
        $this->rules->put('pickup.enabled',true,$owner,'Pickup','boolean');
        $this->rules->put('pickup.location','Test store',$owner,'Pickup','string');
        $this->rules->put('payment.transfer_enabled',true,$owner,'Transfer','boolean');
        $wallet=DB::table('wallets')->insertGetId(['name'=>'Retry wallet','code'=>'test-retry-wallet','is_active'=>true]);
        $account=DB::table('wallet_accounts')->insertGetId(['wallet_id'=>$wallet,'account_name'=>'Test account','account_number'=>'123456789','is_active'=>true]);
        [$product,$variant]=$this->product('RETRYPROOF',$this->category(),5);
        $data=['deliveryMethod'=>'pickup','scheduleMode'=>'asap','payMode'=>'transfer','wallet'=>$account,
            'transferConfirmed'=>'1','expected_total'=>20];
        $this->login($customer);$this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>1])->assertOk();
        $key=(string)Str::uuid();
        $this->postJson('/checkout',$data+['key'=>$key])->assertUnprocessable();
        $this->post('/checkout',$data+['key'=>$key,'paymentProof'=>\Illuminate\Http\UploadedFile::fake()->image('first.png',10,10)],['Accept'=>'application/json'])->assertCreated();
        $first=(int)DB::table('orders')->value('id');$p1=(int)DB::table('payments')->where('order_id',$first)->value('id');
        $this->login($owner);
        $this->postJson('/admin/sales-management/orders/'.$first,['op'=>'approve','related'=>$p1,'reference'=>'REAL-ONE'])->assertOk();
        $this->login($customer);$this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>1])->assertOk();
        $this->post('/checkout',$data+['key'=>(string)Str::uuid(),'paymentProof'=>\Illuminate\Http\UploadedFile::fake()->image('second.png',10,10)],['Accept'=>'application/json'])->assertCreated();
        $second=(int)DB::table('orders')->max('id');$p2=(int)DB::table('payments')->where('order_id',$second)->value('id');
        $this->login($owner);$url='/admin/sales-management/orders/'.$second;
        $this->postJson($url,['op'=>'approve','related'=>$p2,'reference'=>'real-one'])->assertUnprocessable();
        $this->postJson($url,['op'=>'reject','related'=>$p2,'note'=>'Please provide a clearer receipt'])->assertOk();
        $this->login($customer);
        $this->post('/customer/orders/'.$second.'/payment',['wallet'=>$account,'paymentProof'=>\Illuminate\Http\UploadedFile::fake()->image('retry.png',10,10)],['Accept'=>'application/json'])->assertOk();
        $retry=(int)DB::table('payments')->where('order_id',$second)->max('id');
        $this->assertDatabaseHas('payments',['id'=>$retry,'transfer_reference'=>null]);
        $this->login($owner);
        $this->postJson($url,['op'=>'approve','related'=>$retry,'reference'=>'REAL-TWO'])->assertOk();
        $this->assertDatabaseHas('payments',['id'=>$retry,'transfer_reference'=>'REAL-TWO']);
        $this->assertSame(0,DB::table('customer_addresses')->where('user_id',$customer->id)->count());
    }

    public function test_transfer_approval_and_exchange_move_net_sales_to_replacement():void
    {
        $owner=$this->owner();
        $customer=app(AccountService::class)->newCustomer('Customer','transfer@example.invalid',Hash::make('Local-only-test!'));$customer->forceFill(['phone'=>'+967777123456'])->save();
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
            'scheduleMode'=>'asap','payMode'=>'transfer','wallet'=>$account,'transferConfirmed'=>'1',
            'paymentProof'=>\Illuminate\Http\UploadedFile::fake()->image('proof.png',10,10),'expected_total'=>20],['Accept'=>'application/json'])->assertCreated();
        $order=(int)DB::table('orders')->value('id');$payment=(int)DB::table('payments')->value('id');
        $this->login($owner);$url='/admin/sales-management/orders/'.$order;
        $this->postJson($url,['op'=>'advance'])->assertStatus(422);
        $this->assertDatabaseHas('payments',['id'=>$payment,'transfer_reference'=>null]);
        $this->postJson($url,['op'=>'approve','related'=>$payment])->assertUnprocessable()->assertJsonValidationErrors('reference');
        $this->postJson($url,['op'=>'approve','related'=>$payment,'reference'=>'TEST-TRANSFER'])->assertOk();
        $this->assertDatabaseHas('payments',['id'=>$payment,'transfer_reference'=>'TEST-TRANSFER','approved_reference_key'=>hash('sha256',$account.':test-transfer')]);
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


    public function test_reserved_order_partial_payment_and_cash_balance():void
    {
        $owner=$this->owner();$customer=app(AccountService::class)->newCustomer('Customer','partial@example.invalid',Hash::make('Local-only-test!'));
        $customer->forceFill(['phone'=>'+967777123456'])->save();
        $this->rules->put('pickup.enabled',true,$owner,'Pickup','boolean');
        $this->rules->put('pickup.location','Test store',$owner,'Pickup','string');
        $this->rules->put('payment.cash_enabled',true,$owner,'Cash','boolean');
        $this->rules->put('payment.transfer_enabled',true,$owner,'Transfer','boolean');
        $this->rules->put('payment.plan',['deposit'=>true,'depositType'=>'percent','depositValue'=>'50','hours'=>24],$owner,'Plan','json');
        $wallet=DB::table('wallets')->insertGetId(['name'=>'Test wallet','code'=>'partial-wallet','is_active'=>true]);
        $account=DB::table('wallet_accounts')->insertGetId(['wallet_id'=>$wallet,'account_name'=>'Test account','account_number'=>'123456789','is_active'=>true]);
        [,$variant]=$this->product('PARTIAL',$this->category(),5);
        $this->login($customer);$this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>2])->assertOk();
        // A real configured wallet must render in Blade, without leaking the destination before the reservation.
        $this->get('/checkout')->assertOk()->assertSee('name="wallet" value="'.$account.'"',false)
            ->assertSee('Test wallet')->assertDontSee('123456789');
        $quote=$this->postJson('/checkout/quote',['deliveryMethod'=>'pickup'])->assertOk()->assertJsonPath('plans.deposit.upfront','20.00')->json();
        $data=['key'=>(string)Str::uuid(),'deliveryMethod'=>'pickup','scheduleMode'=>'asap','payMode'=>'deposit','wallet'=>$account,'expected_total'=>40,'plan_version'=>$quote['planVersion'],'accept_policy'=>true];
        $this->postJson('/checkout',$data)->assertCreated();
        $order=(int)DB::table('orders')->value('id');$this->postJson('/checkout',$data)->assertCreated();
        $this->assertSame(1,DB::table('orders')->count());$this->assertSame(0,DB::table('payments')->count());$this->assertSame(2,$this->rules->catalog->reserved($variant));
        $this->getJson('/customer/orders/'.$order.'/state')->assertOk()->assertJsonPath('order.payment_plan.remaining',40)->assertJsonPath('order.payment_plan.wallets.0.account_number','123456789');
        $this->login($owner);$url='/admin/sales-management/orders/'.$order;
        $this->postJson($url,['op'=>'advance'])->assertUnprocessable();
        // The submitted plan is immutable after an administrator changes the policy.
        $this->rules->put('payment.plan',['deposit'=>true,'depositType'=>'fixed','depositValue'=>'5','hours'=>1],$owner,'Plan','json');
        $this->login($customer);$proofUrl='/customer/orders/'.$order.'/payment';
        $this->post($proofUrl,['wallet'=>$account,'amount'=>'20','paymentProof'=>\Illuminate\Http\UploadedFile::fake()->image('deposit.png',10,10)],['Accept'=>'application/json'])->assertOk();
        $pid=DB::table('payments')->value('id');$this->login($owner);
        $this->postJson($url,['op'=>'approve','related'=>$pid,'reference'=>'PARTIAL-1'])->assertUnprocessable();
        $this->postJson($url,['op'=>'approve','related'=>$pid,'reference'=>'PARTIAL-1','actual_amount'=>'15'])->assertOk();
        $this->assertDatabaseHas('orders',['id'=>$order,'payment_status_id'=>$this->rules->id('order_payment','partial')]);
        $this->postJson($url,['op'=>'advance'])->assertUnprocessable();
        $this->login($customer);$this->post($proofUrl,['wallet'=>$account,'amount'=>'5','paymentProof'=>\Illuminate\Http\UploadedFile::fake()->image('second.png',10,10)],['Accept'=>'application/json'])->assertOk();
        $pid=DB::table('payments')->max('id');$this->login($owner);
        $this->postJson($url,['op'=>'approve','related'=>$pid,'reference'=>'PARTIAL-2','actual_amount'=>'5'])->assertOk();
        for($i=0;$i<3;$i++)$this->postJson($url,['op'=>'advance'])->assertOk();
        $this->postJson($url,['op'=>'advance'])->assertUnprocessable();
        $this->postJson($url,['op'=>'cash'])->assertOk();$this->postJson($url,['op'=>'cash'])->assertUnprocessable();
        $this->assertDatabaseHas('payments',['order_id'=>$order,'method'=>'cash','amount'=>20]);
        $this->postJson($url,['op'=>'advance'])->assertOk();
        $this->assertDatabaseHas('product_variants',['id'=>$variant,'stock_quantity'=>3]);
        $this->assertDatabaseHas('invoices',['order_id'=>$order,'invoice_type'=>'sale']);
    }

    public function test_expiry_and_late_transfer_are_reconciled_without_reviving_order():void
    {
        $owner=$this->owner();$customer=app(AccountService::class)->newCustomer('Customer','late@example.invalid',Hash::make('Local-only-test!'));
        $customer->forceFill(['phone'=>'+967777123456'])->save();
        $this->rules->put('pickup.enabled',true,$owner,'Pickup','boolean');
        $this->rules->put('pickup.location','Test store',$owner,'Pickup','string');
        $this->rules->put('payment.transfer_enabled',true,$owner,'Transfer','boolean');
        $this->rules->put('payment.plan',['hours'=>1],$owner,'Plan','json');
        $wallet=DB::table('wallets')->insertGetId(['name'=>'Test wallet','code'=>'late-wallet','is_active'=>true]);
        $account=DB::table('wallet_accounts')->insertGetId(['wallet_id'=>$wallet,'account_name'=>'Test account','account_number'=>'123456789','is_active'=>true]);
        [,$variant]=$this->product('EXPIRE',$this->category(),5);
        $this->login($customer);$this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>1])->assertOk();
        $q=$this->postJson('/checkout/quote',['deliveryMethod'=>'pickup'])->assertOk()->json();
        $this->postJson('/checkout',['key'=>(string)Str::uuid(),'deliveryMethod'=>'pickup','scheduleMode'=>'asap','payMode'=>'transfer','wallet'=>$account,'expected_total'=>20,'plan_version'=>$q['planVersion'],'accept_policy'=>true])->assertCreated();
        $order=(int)DB::table('orders')->value('id');
        $this->travel(2)->hours();
        try {
            $this->assertSame(1,app(\App\Services\Shared\Sales\OrderMaintenance::class)->expire());
            $this->assertSame(0,$this->rules->catalog->reserved($variant));
            $this->post('/customer/orders/'.$order.'/payment',['wallet'=>$account,'amount'=>'20','paymentProof'=>\Illuminate\Http\UploadedFile::fake()->image('late.png',10,10)],['Accept'=>'application/json'])->assertOk();
            $pid=DB::table('payments')->value('id');$this->login($owner);
            $this->postJson('/admin/sales-management/orders/'.$order,['op'=>'approve','related'=>$pid,'reference'=>'LATE-PAY','actual_amount'=>'20'])->assertOk();
            $this->assertDatabaseHas('orders',['id'=>$order,'status_id'=>$this->rules->id('orders','cancelled'),'payment_status_id'=>$this->rules->id('order_payment','refund_pending')]);
            $this->assertDatabaseHas('refunds',['order_id'=>$order,'payment_id'=>$pid,'amount'=>20]);
            $this->assertSame(0,$this->rules->catalog->reserved($variant));
        }finally{$this->travelBack();}
    }


    public function test_failed_delivery_keeps_stock_reserved_and_refunds_only_after_return():void
    {
        $owner=$this->owner();$customer=app(AccountService::class)->newCustomer('Customer','refusal@example.invalid',Hash::make('Local-only-test!'));
        $customer->forceFill(['phone'=>'+967777123456'])->save();
        $this->rules->put('delivery.enabled',true,$owner,'Delivery','boolean');
        $this->rules->put('delivery.flat_fee','10',$owner,'Fee','string');
        $this->rules->put('payment.cash_enabled',true,$owner,'Cash','boolean');
        $this->rules->put('payment.transfer_enabled',true,$owner,'Transfer','boolean');
        $this->rules->put('payment.plan',['shipping'=>true,'retainDelivery'=>true,'hours'=>24,'refusalLimit'=>1],$owner,'Plan','json');
        $region=DB::table('delivery_regions')->insertGetId(['name'=>'Test region','code'=>'test-refusal-region','delivery_fee'=>10,'is_active'=>true]);
        $wallet=DB::table('wallets')->insertGetId(['name'=>'Test wallet','code'=>'return-wallet','is_active'=>true]);
        $account=DB::table('wallet_accounts')->insertGetId(['wallet_id'=>$wallet,'account_name'=>'Test account','account_number'=>'123456789','is_active'=>true]);
        [,$variant]=$this->product('FAILEDDELIVERY',$this->category(),5);
        $this->login($customer);$this->postJson('/cart/items',['variant_id'=>$variant,'op'=>'add','qty'=>1])->assertOk();
        $q=$this->postJson('/checkout/quote',['deliveryMethod'=>'delivery','governorate'=>$region])->assertOk()->assertJsonPath('plans.shipping.upfront','10.00')->json();
        $this->postJson('/checkout',['key'=>(string)Str::uuid(),'deliveryMethod'=>'delivery','governorate'=>$region,'city'=>'City','district'=>'District','landmark'=>'Near shop','scheduleMode'=>'asap','payMode'=>'shipping','wallet'=>$account,'expected_total'=>30,'plan_version'=>$q['planVersion'],'accept_policy'=>true])->assertCreated();
        $order=(int)DB::table('orders')->value('id');
        $this->post('/customer/orders/'.$order.'/payment',['wallet'=>$account,'amount'=>'12','paymentProof'=>\Illuminate\Http\UploadedFile::fake()->image('shipping.png',10,10)],['Accept'=>'application/json'])->assertOk();
        $pid=DB::table('payments')->value('id');$this->login($owner);$url='/admin/sales-management/orders/'.$order;
        $this->postJson($url,['op'=>'approve','related'=>$pid,'reference'=>'SHIPPING-1','actual_amount'=>'12'])->assertOk();
        for($j=0;$j<4;$j++)$this->postJson($url,['op'=>'advance'])->assertOk();
        $this->postJson($url,['op'=>'cancel','note'=>'Cannot cancel while in transit'])->assertUnprocessable();
        $this->postJson($url,['op'=>'delivery_failed','note'=>'Refused at destination','refused'=>true])->assertOk();
        $this->assertSame(1,$this->rules->catalog->reserved($variant));
        $this->postJson($url,['op'=>'delivery_returned','note'=>'Returned','returned_confirmed'=>false,'delivery_cost'=>'10'])->assertUnprocessable();
        $this->postJson($url,['op'=>'delivery_returned','note'=>'Returned undamaged','returned_confirmed'=>true,'delivery_cost'=>'11'])->assertUnprocessable();
        $this->postJson($url,['op'=>'delivery_returned','note'=>'Returned undamaged','returned_confirmed'=>true,'delivery_cost'=>'10'])->assertOk();
        $this->assertSame(0,$this->rules->catalog->reserved($variant));
        $this->assertDatabaseHas('orders',['id'=>$order,'delivery_cost_retained'=>10,'status_id'=>$this->rules->id('orders','cancelled')]);
        $this->assertDatabaseHas('refunds',['order_id'=>$order,'amount'=>2,'status_id'=>$this->rules->id('refunds','pending')]);
        $this->assertDatabaseHas('product_variants',['id'=>$variant,'stock_quantity'=>5]);
        $this->assertTrue(app(\App\Services\Shared\Sales\PaymentPlan::class)->restricted($customer->id,['refusalLimit'=>1]));
    }
}


