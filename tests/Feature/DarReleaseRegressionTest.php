<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\Engagement\ModerationRead;
use App\Services\Admin\System\BackupMedia;
use App\Services\Shared\Engagement\{ChatService,ReviewThread};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Integration checks with an isolated SQLite in-memory database only. */
final class DarReleaseRegressionTest extends TestCase
{
    protected function setUp():void
    {
        parent::setUp();
        if(!app()->environment('testing')||config('database.default')!=='sqlite'||config('database.connections.sqlite.database')!==':memory:')
            $this->markTestSkipped('An isolated SQLite in-memory database is required.');
        $ddl=[
            'CREATE TABLE status_groups (id INTEGER PRIMARY KEY,code TEXT,is_active INTEGER)',
            'CREATE TABLE statuses (id INTEGER PRIMARY KEY,group_id INTEGER,code TEXT,behavior_key TEXT,is_active INTEGER)',
            'CREATE TABLE users (id INTEGER PRIMARY KEY,name TEXT,account_type TEXT)',
            'CREATE TABLE products (id INTEGER PRIMARY KEY,name TEXT,deleted_at TEXT)',
            'CREATE TABLE reviews (id INTEGER PRIMARY KEY,user_id INTEGER,product_id INTEGER,parent_id INTEGER,review_type TEXT,rating INTEGER,body TEXT,image_path TEXT,status_id INTEGER,is_pinned INTEGER DEFAULT 0,created_at TEXT)',
            'CREATE TABLE review_likes (review_id INTEGER,user_id INTEGER)',
            'CREATE TABLE support_tickets (id INTEGER PRIMARY KEY,ticket_number TEXT,sender_name TEXT,sender_phone TEXT,sender_email TEXT,ticket_type TEXT,subject TEXT,message TEXT,status_id INTEGER,created_at TEXT)',
            'CREATE TABLE support_ticket_replies (id INTEGER PRIMARY KEY,ticket_id INTEGER,is_internal_note INTEGER,reply_text TEXT)',
            'CREATE TABLE conversations (id INTEGER PRIMARY KEY,customer_id INTEGER,order_id INTEGER,last_message_at TEXT)',
            'CREATE TABLE conversation_participants (conversation_id INTEGER,user_id INTEGER,last_read_message_id INTEGER,last_delivered_message_id INTEGER,last_confirmed_read_message_id INTEGER,is_pinned INTEGER,is_archived INTEGER)',
            'CREATE TABLE messages (id INTEGER PRIMARY KEY,conversation_id INTEGER,sender_id INTEGER,sender_type TEXT,reply_to_id INTEGER,message_body TEXT,attachment_path TEXT,sent_at TEXT,deleted_for_everyone_at TEXT,edited_at TEXT)',
            'CREATE TABLE message_user_states (user_id INTEGER,message_id INTEGER)',
            'CREATE TABLE chat_templates (id INTEGER PRIMARY KEY,is_active INTEGER,sort_order INTEGER,template_type TEXT,trigger_text TEXT,response_text TEXT)',
            'CREATE TABLE store_settings (setting_key TEXT,setting_value TEXT)',
        ];
        foreach($ddl as $sql)DB::statement($sql);
        foreach([1=>'reviews',2=>'support_tickets'] as $id=>$code)DB::table('status_groups')->insert(['id'=>$id,'code'=>$code,'is_active'=>1]);
        foreach([1=>'published',2=>'pending',3=>'hidden',4=>'rejected',5=>'new',6=>'review',7=>'replied',8=>'closed'] as $id=>$code)
            DB::table('statuses')->insert(['id'=>$id,'group_id'=>$id<=4?1:2,'code'=>$code,'behavior_key'=>$code,'is_active'=>1]);
        DB::table('users')->insert([['id'=>1,'name'=>'Admin','account_type'=>'admin'],['id'=>2,'name'=>'Customer','account_type'=>'customer']]);
        DB::table('products')->insert(['id'=>1,'name'=>'A product']);
    }

    private function user(int $id):User
    {
        return (new User)->forceFill(['id'=>$id,'name'=>'Test','account_type'=>$id===1?'admin':'customer']);
    }

    private function request(array $query=[]):Request
    {
        $r=Request::create('/','GET',$query);$r->setUserResolver(fn()=>$this->user(1));return $r;
    }

    private function review(int $id,?int $parent=null,int $user=2,int $status=1,string $text='Review'):void
    {
        DB::table('reviews')->insert(['id'=>$id,'user_id'=>$user,'product_id'=>1,'parent_id'=>$parent,'review_type'=>$parent?'reply':'product',
            'rating'=>$parent?null:5,'body'=>$text,'status_id'=>$status,'is_pinned'=>0,'created_at'=>now()]);
    }

    public function test_reviews_paginate_and_search_old_nested_messages():void
    {
        for($id=1;$id<=25;$id++)$this->review($id);
        $this->review(26,1,2,1,'Unique nested message');
        $this->review(27,26,1);
        $service=app(ModerationRead::class);
        $first=$service->reviews($this->request(['kind'=>'reviews','page'=>1]));
        $this->assertSame(25,$first['pagination']['total']);
        $this->assertSame(2,$first['pagination']['pages']);
        $this->assertSame('25',$first['items'][0]['id']);
        $this->assertSame(25,$first['stats']['count']);
        $second=$service->reviews($this->request(['kind'=>'reviews','page'=>2]));
        $this->assertContains('1',array_column($second['items'],'id'));
        $this->assertContains('27',array_column($second['items'],'id'));
        $found=$service->reviews($this->request(['kind'=>'reviews','q'=>'Unique nested','filter'=>'answered']));
        $this->assertSame(1,$found['pagination']['total']);
        $this->assertSame('1',$found['items'][0]['id']);
    }

    public function test_thread_depth_and_hidden_ancestors_are_enforced():void
    {
        $this->review(1);for($i=2;$i<=5;$i++)$this->review($i,$i-1);
        $thread=app(ReviewThread::class);
        $last=DB::table('reviews')->find(5);$this->assertSame(4,$thread->publicDepth($last));
        try{$thread->assertReplyable($last);$this->fail('Deep reply accepted');}catch(HttpException $e){$this->assertSame(422,$e->getStatusCode());}
        DB::table('reviews')->where('id',2)->update(['status_id'=>3]);
        $this->assertNull($thread->publicDepth($last));
    }

    public function test_tickets_search_and_counts_cover_every_page():void
    {
        for($i=1;$i<=205;$i++)DB::table('support_tickets')->insert(['id'=>$i,'ticket_number'=>'REF-'.$i,'sender_name'=>'Customer','ticket_type'=>'contact','subject'=>$i===1?'Old unique subject':'New subject','message'=>'Question','status_id'=>5,'created_at'=>now()]);
        $service=app(ModerationRead::class);
        $r=$service->tickets($this->request(['page'=>11]));
        $this->assertSame(205,$r['pagination']['total']);$this->assertCount(5,$r['items']);$this->assertSame(205,$r['stats']['new']);
        $r=$service->tickets($this->request(['q'=>'Old unique']));
        $this->assertSame('1',$r['items'][0]['id']);
    }

    public function test_chat_history_and_inbox_have_no_fixed_record_cutoff():void
    {
        for($i=1;$i<=23;$i++)DB::table('conversations')->insert(['id'=>$i,'customer_id'=>2,'last_message_at'=>now()]);
        for($i=1;$i<=55;$i++)DB::table('messages')->insert(['id'=>$i,'conversation_id'=>1,'sender_id'=>2,'sender_type'=>'customer','message_body'=>$i===1?'Old message unique':'Message','sent_at'=>now()]);
        $chat=app(ChatService::class);$admin=$this->user(1);
        $first=$chat->adminState($admin,['page'=>1,'conversation'=>1]);
        $this->assertSame(23,$first['pagination']['total']);$this->assertSame(55,$first['unread']);
        $this->assertCount(50,$first['activeChat']['messages']);$this->assertTrue($first['activeChat']['hasMore']);
        $old=$chat->history($admin,(object)['id'=>1],true,(int)$first['activeChat']['before']);
        $this->assertCount(5,$old['messages']);$this->assertSame('1',$old['messages'][0]['id']);
        $found=$chat->adminState($admin,['q'=>'Old message unique','filter'=>'pending']);
        $this->assertSame(1,$found['pagination']['total']);$this->assertSame('1',$found['chats'][0]['id']);
    }

    public function test_backup_media_roundtrip_and_unsafe_paths():void
    {
        Storage::fake('local');
        $m=app(BackupMedia::class);$path='engagement/backup-test.png';
        Storage::disk('local')->put($path,'fixture-bytes');
        $snapshot=['reviews'=>['rows'=>[['image_path'=>$path,'body'=>'engagement/not-a-real-file.png']]]];
        $bundle=$m->capture($snapshot,0);$this->assertCount(1,$bundle);$this->assertArrayHasKey($path,$bundle);
        $this->assertFalse($m->isMediaPath('uploads/dar-catalog/../file.php'));
        $this->assertFalse($m->isMediaPath('sales/proofs/file.mp4'));
        $this->assertTrue($m->isMediaPath('uploads/dar-marketing/clip.mp4'));
        Storage::disk('local')->delete($path);
        $m->validate($snapshot,$bundle);$created=[];$m->restoreMissing($bundle,$created);
        $this->assertSame('fixture-bytes',Storage::disk('local')->get($path));
        Storage::disk('local')->put($path,'different');
        $this->expectException(\RuntimeException::class);$m->validate($snapshot,$bundle);
    }
}
