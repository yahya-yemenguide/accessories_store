<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Services\Shared\Auth\AccountService;
use Illuminate\Http\Request;
use App\Services\Shared\Catalog\CatalogData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class HomeController extends Controller
{
    public function index(Request $request, AccountService $accounts, CatalogData $catalog, \App\Services\Shared\Marketing\MarketingPublic $marketing): Response|RedirectResponse
    {
        if (!$request->user()
            && ($request->isSecure() || app()->environment('local','testing'))
            && $accounts->ownerSetupAvailable()) {
            return redirect()->route('auth.setup')
                ->header('Cache-Control', 'private, no-store, max-age=0')
                ->header('X-DK-Private', '1');
        }
        $storeCategories=$catalog->categories(true);
        $products=collect($catalog->products(true));
        $prices=app(\App\Services\Front\Catalog\PricePreview::class);
        $featured=$products->filter(fn($p)=>$p['fresh'])->sortByDesc(fn($p)=>[$p['published_at'],$p['id']])->take(12)->values()->all();
        $royalBestSellers=$products->filter(fn($p)=>$p['sold']>0)->sortByDesc('sold')->take(12)->values()->all();
        $featured=$prices->products($featured,$request->user());$royalBestSellers=$prices->products($royalBestSellers,$request->user());
        $liveOffers=$marketing->offers($products->all(),$storeCategories);
        $marketing->rememberAvailability($storeCategories,$products->all(),$liveOffers);
        $liveAds=$marketing->ads($request);
        return response()->view('front.home.index',compact('storeCategories','featured','royalBestSellers','liveOffers','liveAds'))->header('Cache-Control','private, no-store');
    }
}



