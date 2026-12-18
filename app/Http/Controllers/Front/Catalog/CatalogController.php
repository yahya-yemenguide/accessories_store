<?php
namespace App\Http\Controllers\Front\Catalog;

use App\Http\Controllers\Controller;
use App\Services\Shared\Catalog\CatalogData;

final class CatalogController extends Controller
{
    public function __construct(private CatalogData $catalog){}
    public function index(\Illuminate\Http\Request $request, \App\Services\Front\Catalog\PricePreview $prices)
    {
        return response()->view('front.catalog.index',['storeCategories'=>$this->catalog->categories(true),'storeProducts'=>$prices->products($this->catalog->products(true),$request->user())])->header('Cache-Control','private, no-store');
    }
    public function details(int $id, \Illuminate\Http\Request $request, \App\Services\Front\Catalog\PricePreview $prices)
    {
        $product=$this->catalog->products(true,$id)[0]??null;
        abort_unless($product,404);
        $product=$prices->products([$product],$request->user())[0];
        $related=collect($this->catalog->products(true))->reject(fn($p)=>$p['id']===$id)->sortByDesc(fn($p)=>$p['cat']===$product['cat'])->take(8)->values()->all();
        $related=$prices->products($related,$request->user());
        $reviewSummary=app(\App\Services\Front\Engagement\ProductReviews::class)->summary($id);
        return response()->view('front.catalog.details',compact('product','related','reviewSummary','id'))->header('Cache-Control','private, no-store');
    }
}

