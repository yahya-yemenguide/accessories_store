<?php

namespace App\Services\Admin\Engagement;

use App\Services\Shared\Engagement\ReviewThread;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ModerationRead
{
    public function __construct(private SalesRules $rules) {}

    private function page(Builder $query, Request $r, int $size): array
    {
        $total = (clone $query)->count();
        $pages = max(1, (int) ceil($total / $size));
        $page = min($pages, max(1, (int) $r->input('page', 1)));
        return [$query->forPage($page, $size), ['page'=>$page, 'pages'=>$pages, 'total'=>$total, 'perPage'=>$size]];
    }

    private function reviewQuery(): Builder
    {
        return DB::table('reviews as r')->join('users as u','u.id','=','r.user_id')
            ->join('statuses as s','s.id','=','r.status_id')
            ->leftJoin('products as p','p.id','=','r.product_id')->where('s.code','!=','rejected');
    }

    // Match searches/reply status in the complete thread, not just the roots on the current page.
    private function descendant(string $parent, int $depth, string $mode, string $needle = ''): Builder
    {
        $d = 'd'.$depth;
        $u = 'du'.$depth;
        $q = DB::table('reviews as '.$d)->join('users as '.$u,$u.'.id','=',$d.'.user_id')
            ->whereColumn($d.'.parent_id',$parent.'.id')->where($d.'.review_type','reply')
            ->where($d.'.status_id',$mode==='answered'?'=':'!=',$this->rules->id('reviews',$mode==='answered'?'published':'rejected'));
        return $q->where(function(Builder $inner)use($d,$u,$depth,$mode,$needle){
            if ($mode==='answered') $inner->whereIn($u.'.account_type',['admin','employee']);
            else $inner->where($d.'.body','like',$needle)->orWhere($u.'.name','like',$needle);
            if ($depth < ReviewThread::MAX_DEPTH) $inner->orWhereExists($this->descendant($d,$depth+1,$mode,$needle));
        })->selectRaw('1');
    }

    public function reviews(Request $r): array
    {
        $r->validate(['kind'=>'nullable|in:reviews,opinions','page'=>'nullable|integer|min:1','product'=>'nullable|string|max:20',
            'q'=>'nullable|string|max:200','rating'=>'nullable|in:all,positive,negative,1,2,3,4,5','filter'=>'nullable|in:all,visible,hidden,pinned,answered,unanswered']);
        $opinions = $r->input('kind') === 'opinions';
        $query = $this->reviewQuery()->whereNull('r.parent_id')->where('r.review_type',$opinions?'store':'product');
        if ($opinions) $query->whereNull('r.product_id'); else $query->whereNotNull('r.product_id');
        $product = $r->input('product','all');
        if (!$opinions && $product !== 'all') {
            abort_unless(ctype_digit($product) && (int)$product>0,422,'المنتج غير صالح.');
            $query->where('r.product_id',(int)$product);
        }
        $statsQuery = clone $query;
        if ($opinions) {
            $stats = ['count'=>(clone $statsQuery)->count(),'average'=>(float)((clone $statsQuery)->avg('r.rating')??0),
                'visible'=>(clone $statsQuery)->where('s.code','published')->count(),
                'pinned'=>(clone $statsQuery)->where('s.code','published')->where('r.is_pinned',true)->count()];
        } else {
            $bars=(clone $statsQuery)->where('s.code','published')->whereBetween('r.rating',[1,5])->selectRaw('r.rating, COUNT(*) as n')->groupBy('r.rating')->pluck('n','rating');
            $count=0; $sum=0; $distribution=[];
            foreach([1,2,3,4,5] as $n){$distribution[$n]=(int)($bars[$n]??0);$count+=$distribution[$n];$sum+=$n*$distribution[$n];}
            $stats=['count'=>$count,'average'=>$count?$sum/$count:null,'bars'=>$distribution];
        }

        $filter=$r->input('filter','all');
        if ($opinions) {
            if ($filter==='visible') $query->where('s.code','published');
            elseif ($filter==='hidden') $query->where('s.code','!=','published');
            elseif ($filter==='pinned') $query->where('s.code','published')->where('r.is_pinned',true);
        } else {
            if ($filter==='answered') $query->whereExists($this->descendant('r',1,'answered'));
            elseif ($filter==='unanswered') $query->whereNotExists($this->descendant('r',1,'answered'));
        }
        $rating=$r->input('rating','all');
        if ($rating==='positive') $query->whereBetween('r.rating',[4,5]);
        elseif ($rating==='negative') $query->whereBetween('r.rating',[1,2]);
        elseif ($rating!=='all') $query->where('r.rating',(int)$rating);
        $needle=trim((string)$r->input('q',''));
        if ($needle!=='') {
            $needle='%'.$needle.'%';
            $query->where(function(Builder $q)use($needle,$opinions){
                $q->where('u.name','like',$needle)->orWhere('r.body','like',$needle);
                if (!$opinions) $q->orWhere('p.name','like',$needle)->orWhereExists($this->descendant('r',1,'search',$needle));
            });
        }
        if ($opinions) $query->orderByDesc('r.is_pinned');
        [$pageQuery,$pagination]=$this->page($query->orderByDesc('r.id'),$r,$opinions?12:20);
        $columns=['r.*','u.name','u.account_type','s.code as state','p.name as product_name'];
        $roots=$pageQuery->get($columns);
        $rows=$roots->values();
        if (!$opinions) {
            $ids=$roots->pluck('id');
            for($depth=1;$depth<=ReviewThread::MAX_DEPTH && $ids->isNotEmpty();$depth++){
                $children=$this->reviewQuery()->whereIn('r.parent_id',$ids)->where('r.review_type','reply')->orderBy('r.id')->get($columns);
                $rows=$rows->concat($children); $ids=$children->pluck('id');
            }
        }
        $ids=$rows->pluck('id');
        $likes=DB::table('review_likes')->whereIn('review_id',$ids)->selectRaw('review_id, COUNT(*) as n')->groupBy('review_id')->pluck('n','review_id');
        $own=DB::table('review_likes')->where('user_id',$r->user()->id)->whereIn('review_id',$ids)->pluck('review_id')->map(fn($id)=>(int)$id)->all();
        $items=[];$state=[];
        $thread=app(ReviewThread::class);
        foreach($rows as $v){
            $liked=in_array((int)$v->id,$own,true);
            $id=(string)$v->id;
            $depth=$thread->publicDepth($v);
            $state[$id]=['hidden'=>$v->state!=='published','pending'=>$v->state==='pending','pinned'=>(bool)$v->is_pinned,'liked'=>$liked,'replies'=>[],
                'canReply'=>$depth!==null && $depth<ReviewThread::MAX_DEPTH];
            $items[]=['id'=>$id,'name'=>$v->name,'letter'=>mb_substr($v->name?:'ع',0,1),'stars'=>(int)$v->rating,'text'=>$v->body,
                'parent'=>$v->parent_id?(string)$v->parent_id:null,'product'=>$v->product_id?(string)$v->product_id:null,'productName'=>$v->product_name,
                'photo'=>$v->image_path?url('/engagement/reviews/image/'.$v->id):null,'likes'=>max(0,(int)($likes[$v->id]??0)-(int)$liked),
                'staff'=>in_array($v->account_type,['admin','employee'],true),'own'=>(int)$v->user_id===(int)$r->user()->id,
                'date'=>Carbon::parse($v->created_at)->format('Y-m-d')];
        }
        // Preserve the existing royal reply cards, while returning nested staff/customer nodes too.
        return ['items'=>$opinions?[]:$items,'opinions'=>$opinions?$items:[],'state'=>$state,'stats'=>$stats,'pagination'=>$pagination,
            'products'=>$opinions?[]:DB::table('products')->whereNull('deleted_at')->orderBy('name')->get(['id','name'])];
    }

    public function tickets(Request $r): array
    {
        $r->validate(['page'=>'nullable|integer|min:1','q'=>'nullable|string|max:200','status'=>'nullable|in:all,new,review,replied,closed','type'=>'nullable|in:all,contact,complaint,suggestion']);
        $query=DB::table('support_tickets as t')->join('statuses as s','s.id','=','t.status_id');
        $stats=(clone $query)->selectRaw('s.code, COUNT(*) as n')->groupBy('s.code')->pluck('n','code');
        if($r->input('status','all')!=='all')$query->where('s.code',$r->input('status'));
        if($r->input('type','all')!=='all')$query->where('t.ticket_type',$r->input('type'));
        $q=trim((string)$r->input('q',''));
        if($q!=='')$query->where(function(Builder $b)use($q){
            $q='%'.$q.'%';
            $b->where('t.ticket_number','like',$q)->orWhere('t.sender_name','like',$q)->orWhere('t.sender_email','like',$q)
              ->orWhere('t.sender_phone','like',$q)->orWhere('t.subject','like',$q)->orWhere('t.message','like',$q);
        });
        [$pageQuery,$pagination]=$this->page($query->orderByDesc('t.id'),$r,20);
        $rows=$pageQuery->get(['t.*','s.code as state']);
        $replies=DB::table('support_ticket_replies')->whereIn('ticket_id',$rows->pluck('id'))->orderByDesc('id')->get()->groupBy('ticket_id');
        return ['items'=>$rows->map(function($t)use($replies){$rr=$replies->get($t->id,collect());return ['id'=>(string)$t->id,'ref'=>$t->ticket_number,'name'=>$t->sender_name,'phone'=>$t->sender_phone,'email'=>$t->sender_email,'subject'=>$t->subject,'message'=>$t->message,'type'=>$t->ticket_type,'status'=>$t->state,'at'=>Carbon::parse($t->created_at)->getTimestamp()*1000,'reply'=>$rr->firstWhere('is_internal_note',false)->reply_text??'','note'=>$rr->firstWhere('is_internal_note',true)->reply_text??''];})->all(),
            'stats'=>['new'=>(int)($stats['new']??0),'review'=>(int)($stats['review']??0),'done'=>(int)($stats['replied']??0)+(int)($stats['closed']??0)],'pagination'=>$pagination];
    }
}
