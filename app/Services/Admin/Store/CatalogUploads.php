<?php
namespace App\Services\Admin\Store;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CatalogUploads
{
    private array $saved=[];

    public function save(UploadedFile $file): string
    {
        $key=spl_object_id($file);
        if(isset($this->saved[$key]))return $this->saved[$key];
        $ext=match($file->getMimeType()){
            'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp',default=>null,
        };
        if(!$file->isValid()||!$ext)throw ValidationException::withMessages(['image'=>'الصورة غير صالحة.']);
        $name=Str::uuid().'.'.$ext;
        $relative='uploads/dar-catalog/'.$name;
        $file->move(public_path('uploads/dar-catalog'),$name);
        return $this->saved[$key]=$relative;
    }

    public function discard(): void
    {
        foreach($this->saved as $path){
            $file=public_path($path);
            if(is_file($file))@unlink($file);
        }
        $this->saved=[];
    }
}
