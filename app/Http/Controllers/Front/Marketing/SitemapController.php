<?php
namespace App\Http\Controllers\Front\Marketing;

use App\Http\Controllers\Controller;
use App\Services\Shared\Catalog\CatalogData;
use Illuminate\Support\Facades\DB;

final class SitemapController extends Controller
{
    public function __invoke(CatalogData $catalog)
    {
        $escape=fn(string $value)=>htmlspecialchars($value,ENT_XML1|ENT_QUOTES,'UTF-8');
        $urls=[url('/'),route('front.products')];
        foreach(['about','faq','privacy','terms','shipping','returns'] as $section)$urls[]=route('front.info',['section'=>$section]);
        $categories=$catalog->categories(true);
        foreach($categories as $c)$urls[]=route('front.products',['category'=>$c['id']]);
        $ids=array_column($categories,'id');
        // Avoid loading prices, variants or any customer/session data to make this public feed.
        $products=DB::table('products')->whereNull('deleted_at')->where('is_visible',true)
            ->where('status_id',$catalog->status('products','active'))->whereIn('category_id',$ids)
            ->where(fn($q)=>$q->whereNull('published_at')->orWhere('published_at','<=',now()))
            ->orderBy('id')->limit(max(0,49000-count($urls)));
        foreach($products->cursor() as $p)$urls[]=route('front.product.details',['id'=>$p->id]);
        $xml='<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach($urls as $u)$xml.='<url><loc>'.$escape($u).'</loc></url>'."\n";
        return response($xml.'</urlset>',200,['Content-Type'=>'application/xml; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
