<?php
namespace App\Http\Controllers\Front\Catalog;

use App\Http\Controllers\Controller;
use App\Services\Shared\Catalog\CartService;
use Illuminate\Http\Request;
final class CartController extends Controller
{
    public function __construct(private CartService $cart){}
    public function index(Request $r){
        $product=null;$requested=$r->query('add');
        if(is_string($requested)&&ctype_digit($requested)&&(int)$requested>0){
            $product=app(\App\Services\Shared\Catalog\CatalogData::class)->products(true,(int)$requested)[0]??null;
        }
        return response()->view('front.cart.index',['requestedProduct'=>$product,'requestedAdd'=>$requested!==null])->header('Cache-Control','private, no-store')->header('X-DK-Private','1');}
    public function options(Request $r,int $id,\App\Services\Shared\Catalog\CatalogData $catalog,\App\Services\Front\Catalog\PricePreview $prices){
        $products=$catalog->products(true,$id);
        abort_unless($products,404,'المنتج غير متاح.');
        $p=$prices->products($products,$r->user())[0];
        return $this->json(['id'=>$p['id'],'name'=>$p['name'],'image'=>$p['main'],'variants'=>array_map(fn($v)=>[
            'id'=>$v['id'],'color'=>$v['color'],'size'=>$v['size'],'available'=>$v['available'],
            'price'=>$v['display_price'],'original_price'=>$v['original_price'],'image'=>$v['image']
        ],$p['variants'])]);
    }
    public function state(Request $r){return $this->json($this->cart->state($r));}
    public function change(Request $r){
        $d=$r->validate(['variant_id'=>'required|integer|min:1','op'=>'required|in:add,set,remove,select','qty'=>'required_if:op,add,set|integer|min:1|max:100000000','selected'=>'required_if:op,select|boolean']);
        return $this->json($this->cart->change($r,$d));
    }
    private function json(array $data){return response()->json($data)->header('Cache-Control','private, no-store')->header('X-DK-Private','1');}
}
