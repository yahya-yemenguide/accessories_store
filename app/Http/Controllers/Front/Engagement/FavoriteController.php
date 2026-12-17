<?php
namespace App\Http\Controllers\Front\Engagement;
use App\Http\Controllers\Controller;
use App\Services\Shared\Catalog\CatalogData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class FavoriteController extends Controller
{
    public function state(Request $r){return ['ids'=>DB::table('favorites')->where('user_id',$r->user()->id)->orderBy('id')->pluck('product_id')->map(fn($id)=>(string)$id)->all()];}
    public function change(Request $r,CatalogData $catalog)
    {
        $d=$r->validate(['id'=>'required|integer','active'=>'required|boolean']);
        $key=['user_id'=>$r->user()->id,'product_id'=>$d['id']];
        if($d['active']){abort_unless($catalog->products(true,$d['id']),404);DB::table('favorites')->insertOrIgnore($key+['created_at'=>now()]);}else DB::table('favorites')->where($key)->delete();
        return $this->state($r);
    }
}
