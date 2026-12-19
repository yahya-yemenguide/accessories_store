<?php
namespace App\Services\Front\Customer;

use App\Models\User;
use App\Services\Shared\Catalog\CartService;
use App\Services\Shared\Catalog\CatalogData;
use App\Services\Shared\Sales\OrderRead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class CustomerOverview
{
    public function __construct(private OrderRead $orders,private CartService $cart){}
    public function data(Request $request):array
    {
        $u=$request->user();
        $id=(int)$u->id;
        $orders=$this->orders->query()->where('o.user_id',$id);
        $active=(clone $orders)->whereIn('s.code',['review','confirmed','preparing','ready','shipping']);
        $notifications=DB::table('notifications')->where('notifiable_type',User::class)->where('notifiable_id',$id)->whereNull('read_at');
        $latest=(clone $active)->orderByDesc('o.id')->first()??(clone $orders)->orderByDesc('o.id')->first();
        $item=$latest?DB::table('order_items')->where('order_id',$latest->id)->orderBy('id')->first():null;
        $complete=collect([filled($u->name),filled($u->phone),filled($u->email)&&$u->email_verified_at!==null])->filter()->count();
        $avatar=$u->avatar;
        $avatar=is_string($avatar)&&preg_match('~\Acustomer-avatars/[a-f0-9-]{36}\.(jpg|png|webp)\z~D',$avatar)&&Storage::disk('local')->exists($avatar)?route('front.customer.avatar',['v'=>sha1($avatar)]):null;
        $hour=now('Asia/Aden')->hour;
        return [
            'name'=>$u->name,'avatar'=>$avatar,'greeting'=>$hour<12?'صباح الأناقة':($hour<18?'مساء الأناقة':'مساء الجمال'),
            'complete'=>(int)round($complete*100/3),'orders'=>(clone $orders)->count(),'active'=>(clone $active)->count(),
            'favorites'=>DB::table('favorites')->where('user_id',$id)->count(),
            'messages'=>(clone $notifications)->where('type','chat')->count(),'notifications'=>(clone $notifications)->count(),
            'addresses'=>DB::table('customer_addresses')->where('user_id',$id)->count(),
            'cart'=>(int)$this->cart->state($request)['count'],
            'rejected'=>(clone $active)->where('ps.code','rejected')->orderByDesc('o.id')->value('o.order_number'),
            'latest'=>$latest?['reference'=>$latest->order_number,'state'=>$latest->state_label,'payment'=>$latest->payment_label,'total'=>(float)$latest->grand_total,'created'=>$latest->created_at,'name'=>$item?->product_name,'image'=>CatalogData::image($item?->image_path_snapshot)]:null,
        ];
    }
}
