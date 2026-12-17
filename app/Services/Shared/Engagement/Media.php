<?php
namespace App\Services\Shared\Engagement;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Media
{
    public function store(?string $data,string $folder):?string
    {
        if(!$data)return null;
        if(!preg_match('~^data:image/(png|jpeg|webp|gif);base64,([A-Za-z0-9+/=]+)$~D',$data,$m))$this->invalid();
        $bytes=base64_decode($m[2],true);
        if($bytes===false||strlen($bytes)>2*1024*1024)$this->invalid();
        $info=@getimagesizefromstring($bytes);
        if(!$info||$info['mime']!=='image/'.$m[1]||$info[0]>5000||$info[1]>5000)$this->invalid();
        $path=$folder.'/'.Str::uuid().'.'.($m[1]==='jpeg'?'jpg':$m[1]);
        if(!Storage::disk('local')->put($path,$bytes))$this->invalid();
        return $path;
    }
    private function invalid():never {throw ValidationException::withMessages(['image'=>'الصورة غير صالحة أو يتجاوز حجمها 2 ميغابايت.']);}
    public function url(?string $path):?string
    {
        return $path?url('/dar-media/'.rtrim(strtr(base64_encode($path),'+/','-_'),'=')):null;
    }
    public function response(string $path)
    {
        abort_unless(preg_match('~^(engagement|identity|wallets)/[a-f0-9-]+\.(png|jpg|webp|gif)$~D',$path)&&Storage::disk('local')->exists($path),404);
        return Storage::disk('local')->response($path,null,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'],'inline');
    }
}
