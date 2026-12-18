<?php
namespace App\Services\Shared\System;
use App\Services\Shared\Sales\SalesRules;
use App\Services\Shared\Engagement\Media;
final class StoreIdentity
{
    public function __construct(private SalesRules $rules,private Media $media){}
    public function data():array
    {
        $logo=$this->rules->setting('identity.logo');$icon=$this->rules->setting('identity.icon');
        return ['name'=>$this->rules->setting('identity.store_name','دار الكردي'),'subtitle'=>$this->rules->setting('identity.store_subtitle','للإكسسوارات'),'tagline'=>$this->rules->setting('identity.tagline','أناقة تليق بذوقك'),'full'=>$logo?$this->media->url($logo):asset('assets/images/front/dar-alkurdi-full.png'),'mark'=>$logo?$this->media->url($logo):asset('assets/images/front/dar-alkurdi-mark.png'),'icon'=>$icon?$this->media->url($icon):asset('assets/images/front/dar-alkurdi-icon.png')];
    }
}
