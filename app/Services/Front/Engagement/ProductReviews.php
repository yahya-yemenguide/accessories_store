<?php

namespace App\Services\Front\Engagement;

use App\Models\User;
use App\Services\Front\Auth\CustomerAccess;
use App\Services\Shared\Engagement\Media;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\{DB,Storage};

final class ProductReviews
{
    private const MAX_DEPTH = 4;

    public function __construct(private SalesRules $rules,private CustomerAccess $access,private Media $media) {}

    private function published(): int { return $this->rules->id('reviews','published'); }
    private function query(int $product) {
        return DB::table('reviews')->where('product_id',$product)->where('status_id',$this->published());
    }
    private function roots(int $product) {
        return $this->query($product)->whereNull('parent_id')->where('review_type','product')->whereBetween('rating',[1,5]);
    }
    public function summary(int $product): array
    {
        $counts=$this->roots($product)->selectRaw('rating,COUNT(*) AS total')->groupBy('rating')->pluck('total','rating');
        $bars=[];$sum=0;$count=0;
        for($i=1;$i<=5;$i++){
            $n=(int)($counts[$i]??0);$bars[$i]=$n;$sum+=$i*$n;$count+=$n;
        }
        return ['count'=>$count,'average'=>$count?round($sum/$count,1):null,'bars'=>$bars];
    }
    public function requireProduct(int $product): void {
        abort_unless($this->rules->catalog->products(true,$product),404);
    }

    // A reply is public only if every ancestor is published and belongs to the same product/thread.
    public function publicDepth(object $row): ?int
    {
        $product=$row->product_id;
        $published=$this->published();$depth=0;$seen=[];
        while(true){
            if($row->status_id!=$published || $row->product_id!=$product || isset($seen[$row->id]))return null;
            $seen[$row->id]=true;
            if(!$row->parent_id){
                if($product!==null && ($row->review_type!=='product'||(int)$row->rating<1||(int)$row->rating>5))return null;
                if($product===null && $row->review_type!=='store')return null;
                return $depth;
            }
            if(++$depth>self::MAX_DEPTH)return null;
            $parent=DB::table('reviews')->where('id',$row->parent_id)->first();
            if(!$parent)return null;
            $row=$parent;
        }
    }

    private function purchasedItem(int $user,int $product): ?int {
        $item=DB::table('order_items as i')->join('orders as o','o.id','=','i.order_id')
            ->join('product_variants as v','v.id','=','i.variant_id')->where('o.user_id',$user)
            ->where('o.status_id',$this->rules->id('orders','delivered'))->where('v.product_id',$product)
            ->orderByDesc('i.id')->value('i.id');
        return $item?(int)$item:null;
    }
    private function ownRoot(int $user,int $product): ?object {
        return DB::table('reviews')->where('user_id',$user)->where('product_id',$product)->whereNull('parent_id')
            ->where('review_type','product')->where('status_id','!=',$this->rules->id('reviews','rejected'))->orderByDesc('id')->first();
    }
    private function permission(?User $user,int $product): array {
        $signed=(bool)($user&&$this->access->allowed($user));
        if(!$signed)return ['signed'=>false,'canReview'=>false,'message'=>'سجّلي الدخول للمشاركة في التقييمات.'];
        $existing=$this->ownRoot($user->id,$product);
        if($existing)return ['signed'=>true,'canReview'=>false,'message'=>$existing->status_id==$this->rules->id('reviews','pending')?'تقييمكِ بانتظار المراجعة.':'لديكِ تقييم سابق لهذا المنتج. يمكنكِ المشاركة بالردود.'];
        $can=$this->purchasedItem($user->id,$product)!==null;
        return ['signed'=>true,'canReview'=>$can,'message'=>$can?'':'يمكنكِ تقييم القطعة بعد استلام طلبكِ، والمشاركة بالردود الآن.'];
    }
    public function state(int $product,?User $user,string $filter='all',int $page=1,?int $parent=null): array
    {
        $this->requireProduct($product);
        $depth=0;
        if($parent){
            $p=$this->query($product)->where('id',$parent)->first();
            abort_unless($p&&($d=$this->publicDepth($p))!==null,404);
            $depth=$d+1;
            abort_if($depth>self::MAX_DEPTH,422,'بلغت المحادثة أقصى عمق للردود.');
            $q=$this->query($product)->where('parent_id',$parent)->where('review_type','reply')->orderBy('id');
        }else{
            $q=$this->roots($product);
            if($filter==='positive')$q->where('rating','>=',4);
            elseif($filter==='negative')$q->where('rating','<=',2);
            elseif(in_array($filter,['1','2','3','4','5'],true))$q->where('rating',(int)$filter);
            $q->orderByDesc('is_pinned')->orderByDesc('id');
        }
        $rows=$q->paginate(20,['reviews.*'],'page',$page);$ids=$rows->getCollection()->pluck('id')->all();
        $likes=DB::table('review_likes')->whereIn('review_id',$ids)->selectRaw('review_id,COUNT(*) AS total')->groupBy('review_id')->pluck('total','review_id');
        $counts=$depth<self::MAX_DEPTH?$this->query($product)->whereIn('parent_id',$ids)->where('review_type','reply')->selectRaw('parent_id,COUNT(*) AS total')->groupBy('parent_id')->pluck('total','parent_id'):collect();
        $permission=$this->permission($user,$product);
        $mine=$permission['signed']?DB::table('review_likes')->where('user_id',$user->id)->whereIn('review_id',$ids)->pluck('review_id')->map(fn($v)=>(string)$v)->all():[];
        $authors=DB::table('users')->whereIn('id',$rows->getCollection()->pluck('user_id'))->get(['id','name','account_type'])->keyBy('id');
        $items=$rows->getCollection()->map(function($v)use($authors,$likes,$counts,$mine,$permission,$user,$depth){
            $author=$authors->get($v->user_id);$staff=in_array($author?->account_type,['admin','employee'],true);
            return ['id'=>(string)$v->id,'name'=>$staff?'دار الكردي':($author?->name?:'عميلة'),
                'staff'=>$staff,'stars'=>$v->parent_id?null:(int)$v->rating,'text'=>$v->body,'created'=>$v->created_at,
                'photo'=>$v->image_path?url('/engagement/reviews/image/'.$v->id):null,
                'likes'=>(int)($likes[$v->id]??0),'liked'=>in_array((string)$v->id,$mine,true),
                'own'=>$permission['signed']&&(int)$v->user_id===(int)$user->id,'replies'=>(int)($counts[$v->id]??0),
                'canReply'=>$permission['signed']&&$depth<self::MAX_DEPTH,'pinned'=>(bool)$v->is_pinned];
        })->values()->all();
        $pending=[];
        if(!$parent&&$filter==='all'&&$page===1&&$permission['signed']){
            $own=$this->ownRoot($user->id,$product);
            if($own&&$own->status_id==$this->rules->id('reviews','pending')){
                $pending[]=['id'=>(string)$own->id,'name'=>$user->name?:'عميلة','staff'=>false,'stars'=>(int)$own->rating,
                    'text'=>$own->body,'created'=>$own->created_at,'photo'=>$own->image_path?url('/engagement/reviews/image/'.$own->id):null,
                    'likes'=>0,'liked'=>false,'own'=>true,'replies'=>0,'canReply'=>false,'pinned'=>false,'pending'=>true];
            }
        }
        return ['items'=>$items,'pending'=>$pending,'summary'=>$this->summary($product),'permission'=>$permission,'page'=>$rows->currentPage(),'pages'=>$rows->lastPage()];
    }

    public function change(User $user,int $product,array $data): array
    {
        abort_unless($this->access->allowed($user),403);
        $this->requireProduct($product);
        $action=$data['action'];$stored=null;
        try {
            return DB::transaction(function()use($user,$product,$data,$action,&$stored){
                DB::table('users')->where('id',$user->id)->lockForUpdate()->first();
                $text=trim($data['text']??'');$image=$data['image']??null;
                $row=null;
                if($action!=='create'){
                    $row=DB::table('reviews')->where('product_id',$product)->where('id',$data['id']??0)->lockForUpdate()->first();
                    abort_unless($row,404);
                    if(in_array($action,['like','unlike','reply'],true))abort_unless($this->publicDepth($row)!==null,404);
                    else abort_unless((int)$row->user_id===(int)$user->id&&$row->status_id!=$this->rules->id('reviews','rejected'),403);
                }
                if($action==='like'||$action==='unlike'){
                    if($action==='like')DB::table('review_likes')->insertOrIgnore(['review_id'=>$row->id,'user_id'=>$user->id,'created_at'=>now()]);
                    else DB::table('review_likes')->where('review_id',$row->id)->where('user_id',$user->id)->delete();
                    return ['message'=>'تم الحفظ.','likes'=>DB::table('review_likes')->where('review_id',$row->id)->count(),'liked'=>$action==='like'];
                }
                if($action==='delete'){
                    DB::table('reviews')->where('id',$row->id)->update(['status_id'=>$this->rules->id('reviews','rejected'),'is_pinned'=>false,'updated_at'=>now()]);
                    return ['message'=>'تم حذف مشاركتكِ من العرض.'];
                }
                $root=$action==='create'||($action==='edit'&&!$row->parent_id);
                abort_unless($text!=='',422,'اكتبي نص المشاركة.');
                if($root)abort_unless(isset($data['rating'])&&$data['rating']>=1&&$data['rating']<=5,422,'اختاري عدد النجوم.');
                $item=null;
                if($action==='create'){
                    $item=$this->purchasedItem($user->id,$product);
                    abort_unless($item,422,'يتاح تقييم المنتج بعد استلامه.');
                    abort_if($this->ownRoot($user->id,$product),422,'سبق أن أرسلتِ تقييمًا لهذا المنتج.');
                }
                if($action==='reply')abort_if($this->publicDepth($row)>=self::MAX_DEPTH,422,'بلغت المحادثة أقصى عمق للردود.');
                if($image)$stored=$this->media->store($image,'engagement');
                $pending=$this->rules->id('reviews','pending');
                if($action==='edit'){
                    $path=$stored?:(!empty($data['keepImage'])?$row->image_path:null);
                    DB::table('reviews')->where('id',$row->id)->update(['body'=>$text,'rating'=>$root?$data['rating']:null,'image_path'=>$path,
                        'status_id'=>$pending,'is_pinned'=>false,'moderated_by'=>null,'moderated_at'=>null,'moderation_reason'=>null,'edited_at'=>now(),'updated_at'=>now()]);
                }else{
                    DB::table('reviews')->insert(['user_id'=>$user->id,'product_id'=>$product,'order_item_id'=>$item,
                        'parent_id'=>$action==='reply'?$row->id:null,'review_type'=>$action==='reply'?'reply':'product',
                        'rating'=>$root?$data['rating']:null,'body'=>$text,'image_path'=>$stored,'status_id'=>$pending,'created_at'=>now(),'updated_at'=>now()]);
                }
                return ['message'=>$action==='reply'?'تم إرسال ردكِ للمراجعة.':($action==='edit'?'تم إرسال التعديل للمراجعة.':'تم إرسال تقييمكِ للمراجعة.')];
            });
        } catch(\Throwable $e) {
            if($stored)Storage::disk('local')->delete($stored);
            throw $e;
        }
    }
}
