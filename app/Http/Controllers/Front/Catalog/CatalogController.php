<?php
namespace App\Http\Controllers\Front\Catalog;

use App\Http\Controllers\Controller;
use App\Services\Shared\Catalog\CatalogData;
use Illuminate\Support\Facades\DB;

final class CatalogController extends Controller
{
    public function __construct(private CatalogData $catalog){}
    public function index()
    {
        return response()->view('front.catalog.index',['storeCategories'=>$this->catalog->categories(true),'storeProducts'=>$this->catalog->products(true)])->header('Cache-Control','private, no-store');
    }
    public function details(int $id)
    {
        $product=$this->catalog->products(true,$id)[0]??null;
        abort_unless($product,404);
        $related=collect($this->catalog->products(true))->reject(fn($p)=>$p['id']===$id)->sortByDesc(fn($p)=>$p['cat']===$product['cat'])->take(8)->values()->all();
        $reviews=DB::table('reviews')->where('product_id',$id)->whereNull('parent_id')->where('status_id',$this->catalog->status('reviews','published'))->whereBetween('rating',[1,5])->orderByDesc('id')->limit(50)->get(['rating','body','created_at']);
        return response()->view('front.catalog.details',compact('product','related','reviews','id'))->header('Cache-Control','private, no-store');
    }
}
