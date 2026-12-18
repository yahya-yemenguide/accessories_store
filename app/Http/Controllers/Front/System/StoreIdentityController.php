<?php
namespace App\Http\Controllers\Front\System;

use App\Services\Shared\System\StoreIdentity;
use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\Storage;

final class StoreIdentityController
{
    public function manifest()
    {
        $i=StoreIdentity::current();
        $base=rtrim(url('/'),'/').'/';
        $icons=[];
        foreach([192,512] as $size)$icons[]=['src'=>route('front.identity.icon',['size'=>$size,'v'=>$i['revision']]),'sizes'=>$size.'x'.$size,'type'=>'image/png','purpose'=>'any'];
        return response()->json(['id'=>$base,'name'=>$i['full_name'],'short_name'=>$i['name'],'description'=>$i['tagline'],'lang'=>'ar','dir'=>'rtl','start_url'=>$base,'scope'=>$base,'display'=>'standalone','background_color'=>'#35190f','theme_color'=>'#35190f','icons'=>$icons],200,['Content-Type'=>'application/manifest+json','Cache-Control'=>'no-store']);
    }
    public function icon(int $size,SalesRules $rules)
    {
        abort_unless(in_array($size,[192,512],true),404);
        $path=$rules->setting('identity.icon')?:$rules->setting('identity.logo');
        if(is_string($path)&&preg_match('~^identity/[a-f0-9-]+\.(png|jpg|webp|gif)$~D',$path)&&Storage::disk('local')->exists($path)){
            if(!function_exists('imagecreatefromstring'))return redirect()->away(StoreIdentity::current()['icon'])->header('Cache-Control','no-store');
            $src=@imagecreatefromstring(Storage::disk('local')->get($path));
            if($src){
                $w=imagesx($src);$h=imagesy($src);$scale=min($size/$w,$size/$h);
                $tw=max(1,(int)round($w*$scale));$th=max(1,(int)round($h*$scale));
                $out=imagecreatetruecolor($size,$size);
                imagealphablending($out,false);imagesavealpha($out,true);
                imagefill($out,0,0,imagecolorallocatealpha($out,0,0,0,127));
                imagecopyresampled($out,$src,intdiv($size-$tw,2),intdiv($size-$th,2),0,0,$tw,$th,$w,$h);
                ob_start();imagepng($out);$bytes=ob_get_clean();imagedestroy($src);imagedestroy($out);
                return response($bytes,200,['Content-Type'=>'image/png','Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff']);
            }
        }
        return response()->file(public_path('pwa-icons/royal-gold-v6-'.$size.'.png'),['Cache-Control'=>'no-store']);
    }
}
