<?php
namespace App\Services\Shared\Catalog;

use App\Services\Shared\Auth\AccountStatus;
use Illuminate\Support\Facades\DB;

final class CatalogData
{
    public function __construct(private AccountStatus $statuses) {}

    public function status(string $group,string $code): int
    {
        $id=$this->statuses->statusId($group,$code);
        abort_unless($id!==null,503,'بيانات الحالات المرجعية غير مكتملة.');
        return $id;
    }

    public static function image(?string $path): ?string
    {
        if(!$path || str_contains($path,'..') || !preg_match('~^[a-zA-Z0-9_./-]+$~D',$path))return null;
        return asset(ltrim($path,'/'));
    }

    public function categories(bool $public=false): array
    {
        $q=DB::table('categories')->whereNull('deleted_at')->where('status_id','!=',$this->status('categories','archived'));
        if($public)$q->where('is_visible',true)->where('status_id',$this->status('categories','active'));
        $all=$q->orderBy('sort_order')->orderBy('id')->get();
        // A descendant of a hidden or missing parent must never be public.
        if($public){
            $by=$all->keyBy('id');
            $all=$all->filter(function($row)use($by){
                $seen=[$row->id=>true];$parent=$row->parent_id;
                while($parent!==null){if(isset($seen[$parent])||!$by->has($parent))return false;$seen[$parent]=true;$parent=$by[$parent]->parent_id;}
                return true;
            })->values();
        }
        $active=$this->status('categories','active');
        $countQuery=DB::table('products')->whereNull('deleted_at');
        if($public)$countQuery->where('is_visible',true)->where('status_id',$this->status('products','active'))->where(fn($q)=>$q->whereNull('published_at')->orWhere('published_at','<=',now()));
        $counts=$countQuery->groupBy('category_id')->selectRaw('category_id, COUNT(*) AS total')->pluck('total','category_id');
        return $all->map(fn($c)=>[
            'id'=>(int)$c->id,'name'=>$c->name,'description'=>$c->description??'','cover'=>self::image($c->cover_image),
            'active'=>(bool)$c->is_visible && (int)$c->status_id===$active,
            'count'=>(int)($counts[$c->id]??0),'slug'=>$c->slug,
        ])->all();
    }

    public function reservedQuery()
    {
        return DB::table('inventory_reservations')->where('status_id',$this->status('inventory_reservations','reserved'))
            ->where(function($q){$q->whereNull('expires_at')->orWhere('expires_at','>',now());});
    }

    public function reserved(int $variant): int
    {
        return (int)$this->reservedQuery()->where('variant_id',$variant)->sum('quantity');
    }

    private function publicProductsQuery()
    {
        return DB::table('products as p')->whereNull('p.deleted_at')->where('p.status_id',$this->status('products','active'))
            ->where('p.is_visible',true)->whereIn('p.category_id',array_column($this->categories(true),'id'))
            ->where(fn($q)=>$q->whereNull('p.published_at')->orWhere('p.published_at','<=',now()));
    }

    /** Net sold units: delivered non-gift items minus completed returns/exchanges plus replacements. */
    public function soldCounts($ids):array
    {
        if(count($ids)===0)return [];
        $delivered=$this->status('orders','delivered');$completed=$this->status('returns','completed');
        $base=DB::table('order_items as oi')->join('orders as o','o.id','=','oi.order_id')->where('o.status_id',$delivered)->where('oi.is_gift',false);
        $sold=(clone $base)->join('product_variants as v','v.id','=','oi.variant_id')->whereIn('v.product_id',$ids)
            ->groupBy('v.product_id')->selectRaw('v.product_id,SUM(oi.quantity) AS qty')->pluck('qty','product_id')->all();
        $returns=(clone $base)->join('return_requests as rr','rr.order_item_id','=','oi.id')->where('rr.status_id',$completed);
        foreach((clone $returns)->join('product_variants as v','v.id','=','oi.variant_id')->whereIn('v.product_id',$ids)->groupBy('v.product_id')->selectRaw('v.product_id,SUM(rr.quantity) AS qty')->pluck('qty','product_id') as $id=>$qty)$sold[$id]=($sold[$id]??0)-(int)$qty;
        foreach((clone $returns)->where('rr.type','exchange')->join('product_variants as v','v.id','=','rr.replacement_variant_id')->whereIn('v.product_id',$ids)->groupBy('v.product_id')->selectRaw('v.product_id,SUM(rr.replacement_quantity) AS qty')->pluck('qty','product_id') as $id=>$qty)$sold[$id]=($sold[$id]??0)+(int)$qty;
        return array_map(fn($n)=>max(0,(int)$n),$sold);
    }

    /** Navigation needs identifiers and availability, not every variant or photo. */
    public function publicSummaries():array
    {
        $rows=$this->publicProductsQuery()->get(['p.id','p.name','p.category_id','p.published_at','p.created_at']);
        $sold=$this->soldCounts($rows->pluck('id'));
        return $rows->map(fn($p)=>['id'=>(int)$p->id,'name'=>$p->name,'cat'=>(int)$p->category_id,
            'fresh'=>now()->subDays(30)->lte(\Illuminate\Support\Carbon::parse($p->published_at??$p->created_at??'1970-01-01')),
            'sold'=>$sold[$p->id]??0])->all();
    }

    public function related(int $id,int $category,int $limit=8):array
    {
        $ids=$this->publicProductsQuery()->where('p.id','!=',$id)->orderByRaw('CASE WHEN p.category_id = ? THEN 0 ELSE 1 END',[$category])->orderByDesc('p.id')->limit(max(1,min(24,$limit)))->pluck('p.id')->all();
        if(!$ids)return [];
        $rows=collect($this->products(true,null,$ids))->keyBy('id');
        return array_values(array_filter(array_map(fn($i)=>$rows->get((int)$i),$ids)));
    }

    public function products(bool $public=false,?int $only=null,?array $idsFilter=null): array
    {
        $active=$this->status('products','active');
        $q=($public?$this->publicProductsQuery():DB::table('products as p')->whereNull('p.deleted_at')->where('p.status_id','!=',$this->status('products','archived')))
            ->join('categories as c','c.id','=','p.category_id')->select('p.*','c.name as category_name');
        if($only!==null)$q->where('p.id',$only);
        if($idsFilter!==null)$q->whereIn('p.id',$idsFilter);
        $rows=$q->orderByDesc('p.id')->get();
        $ids=$rows->pluck('id');
        if($ids->isEmpty())return [];
        $reserved=$this->reservedQuery()->selectRaw('variant_id, SUM(quantity) AS total')->groupBy('variant_id');
        $variants=DB::table('product_variants as v')->join('colors as color','color.id','=','v.color_id')
            ->join('sizes as size','size.id','=','v.size_id')->leftJoinSub($reserved,'r','r.variant_id','=','v.id')
            ->whereIn('v.product_id',$ids)->whereNull('v.deleted_at')->where('v.is_active',true)
            ->select('v.*','color.name as color_name','color.code as color_code','size.name as size_name','size.code as size_code','r.total as reserved')
            ->orderBy('v.id')->get()->groupBy('product_id');
        $images=DB::table('product_images')->whereIn('product_id',$ids)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')->get()->groupBy('product_id');
        $bests=$this->soldCounts($ids);
        return $rows->map(function($p)use($active,$variants,$images,$bests,$public){
            $photos=$images->get($p->id,collect());$general=$photos->whereNull('variant_id')->values();
            $vs=$variants->get($p->id,collect())->map(function($v)use($p,$photos,$public){
                $image=$photos->firstWhere('variant_id',$v->id);
                $row=['id'=>(int)$v->id,'color'=>$v->color_code==='none'?'':$v->color_name,
                    'size'=>$v->size_code==='none'?'':$v->size_name,'available'=>max(0,(int)$v->stock_quantity-(int)$v->reserved),
                    'image'=>self::image($image?->image_path),'image_id'=>$image?(int)$image->id:null,
                    'price'=>(float)($v->selling_price??$p->selling_price)];
                if(!$public)$row+=['qty'=>(int)$v->stock_quantity,'reserved'=>(int)$v->reserved,'limit'=>(int)($v->low_stock_threshold??$p->low_stock_threshold)];
                return $row;
            })->values()->all();
            $main=$general->first();$extras=$general->slice(1)->values();
            $available=array_sum(array_column($vs,'available'));
            $row=['id'=>(int)$p->id,'name'=>$p->name,'cat'=>(int)$p->category_id,'category'=>$p->category_name,
                'sku'=>$p->sku,'description'=>$p->description,'material'=>$p->material??'','specs'=>$p->specifications??'',
                'price'=>$public&&count($vs)?min(array_column($vs,'price')):(float)$p->selling_price,'active'=>(bool)$p->is_visible&&(int)$p->status_id===$active,
                'featured'=>(bool)$p->is_featured,'main'=>self::image($main?->image_path),
                'extra'=>$extras->filter(fn($i)=>self::image($i->image_path)!==null)->map(fn($i)=>self::image($i->image_path))->values()->all(),
                'variants'=>$vs,'qty'=>$available,'sold'=>(int)($bests[$p->id]??0),
                'published_at'=>\Illuminate\Support\Carbon::parse($p->published_at??$p->created_at??'1970-01-01')->getTimestamp(),
                'fresh'=>now()->subDays(30)->lte(\Illuminate\Support\Carbon::parse($p->published_at??$p->created_at??'1970-01-01')),
                'variant'=>implode('، ',array_map(fn($v)=>trim($v['color'].' '.$v['size']),$vs)),
            ];
            if(!$public)$row+=['cost'=>(float)$p->cost_price,'limit'=>(int)$p->low_stock_threshold,
                'main_id'=>$main?(int)$main->id:null,'extra_ids'=>$extras->filter(fn($i)=>self::image($i->image_path)!==null)->pluck('id')->map(fn($id)=>(int)$id)->all(),
                'physical'=>array_sum(array_column($vs,'qty')),'reserved'=>array_sum(array_column($vs,'reserved'))];
            else {
                // No internal image IDs or private inventory figures in public output.
                foreach($row['variants'] as &$variant)unset($variant['image_id']);
                unset($variant);
            }
            return $row;
        })->all();
    }
}
