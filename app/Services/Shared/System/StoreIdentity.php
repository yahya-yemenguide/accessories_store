<?php
namespace App\Services\Shared\System;

use App\Services\Shared\Sales\SalesRules;
use App\Services\Shared\Engagement\Media;
use Illuminate\Support\Facades\DB;

/** The single source of the storefront, admin, mail and installation identity. */
final class StoreIdentity
{
    private const KEYS=['store_name','store_subtitle','tagline','logo','icon'];
    public function __construct(private SalesRules $rules,private Media $media){}

    public static function current():array
    {
        return app(self::class)->data();
    }

    public static function invalidate():void
    {
        if(app()->bound('request'))request()->attributes->remove('_dar_store_identity');
    }

    public function data():array
    {
        $request=app()->bound('request')?request():null;
        if($request && ($cached=$request->attributes->get('_dar_store_identity'))!==null)return $cached;
        // Setup and error pages can render before the database is available.
        try{
            $values=DB::table('store_settings')->whereIn('setting_key',array_map(fn($k)=>'identity.'.$k,self::KEYS))->pluck('setting_value','setting_key');
            $get=fn($key,$default=null)=>$values->has('identity.'.$key)?(json_decode($values['identity.'.$key],true)??$default):$default;
        }catch(\Throwable $e){
            $get=fn($key,$default=null)=>$default;
        }
        $name=trim((string)$get('store_name','دار الكردي'))?:'دار الكردي';
        $subtitle=(string)$get('store_subtitle','للإكسسوارات');
        $tagline=(string)$get('tagline','أناقة تليق بذوقك');
        $logo=$get('logo');$icon=$get('icon');
        $customLogo=is_string($logo)&&preg_match('~^identity/[a-f0-9-]+\.(png|jpg|webp|gif)$~D',$logo)?$logo:null;
        $customIcon=is_string($icon)&&preg_match('~^identity/[a-f0-9-]+\.(png|jpg|webp|gif)$~D',$icon)?$icon:null;
        $data=['name'=>$name,'subtitle'=>$subtitle,'tagline'=>$tagline,'full_name'=>trim($name.' '.$subtitle),
            'full'=>$customLogo?$this->media->url($customLogo):asset('assets/images/front/dar-alkurdi-full.png'),
            'mark'=>$customLogo?$this->media->url($customLogo):asset('assets/images/front/dar-alkurdi-mark.png'),
            'icon'=>($customIcon??$customLogo)?$this->media->url($customIcon??$customLogo):asset('assets/images/front/dar-alkurdi-icon.png'),
            'revision'=>substr(hash('sha256',json_encode([$name,$subtitle,$tagline,$customLogo,$customIcon],JSON_UNESCAPED_UNICODE)),0,20)];
        if($request)$request->attributes->set('_dar_store_identity',$data);
        return $data;
    }
}
