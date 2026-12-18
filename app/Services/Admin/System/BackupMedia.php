<?php

namespace App\Services\Admin\System;

use Illuminate\Support\Facades\Storage;

/**
 * Only immutable upload paths owned by this application are bundled.
 * Never includes .env, credentials, arbitrary paths, or executable files.
 */
final class BackupMedia
{
    // Absolute format ceiling; the configured/runtime limit is calculated separately.
    public const MAX_PAYLOAD = BackupLimits::MAX_MIB * BackupLimits::MIB;

    public function isMediaPath(string $path): bool
    {
        if(preg_match('~\.(mp4|webm)$~i',$path)&&!str_starts_with($path,'uploads/dar-marketing/'))return false;
        return preg_match('~\A(?:uploads/dar-(?:catalog|marketing)|engagement|identity|wallets|admin-avatars|customer-avatars|sales/proofs)/[A-Za-z0-9_-]{1,120}\.(?:png|jpe?g|webp|gif|mp4|webm)\z~Di',$path)===1;
    }

    private function location(string $path): string
    {
        if (!$this->isMediaPath($path)) throw new BackupException('مسار مرفق غير صالح في النسخة.');
        $public=str_starts_with($path,'uploads/');
        $root=$public?public_path():Storage::disk('local')->path('');
        $current=rtrim($root,'/\\');
        foreach(explode('/',$path) as $part){
            $current.=DIRECTORY_SEPARATOR.$part;
            if(is_link($current))throw new BackupException('لا يمكن التعامل مع رابط رمزي في مجلد المرفقات.');
        }
        return $current;
    }

    private function addPath(mixed $path,array &$paths):void
    {
        if(is_string($path)&&$this->isMediaPath($path))$paths[$path]=true;
    }

    private function references(array $snapshot,array &$paths):void
    {
        $columns=[
            'users'=>['avatar'],'categories'=>['cover_image'],'product_images'=>['image_path'],
            'order_items'=>['image_path_snapshot'],'payments'=>['proof_path'],'wallets'=>['logo'],
            'offers'=>['artwork_path'],'advertisements'=>['media_path','thumbnail_path'],
            'reviews'=>['image_path'],'messages'=>['attachment_path'],'support_ticket_replies'=>['attachment_path']
        ];
        foreach($columns as $table=>$fields)foreach($snapshot[$table]['rows']??[] as $row)
            foreach($fields as $field)$this->addPath($row[$field]??null,$paths);
        foreach($snapshot['store_settings']['rows']??[] as $row){
            $key=$row['setting_key']??'';
            if(!in_array($key,['identity.logo','identity.icon','marketing.hero'],true))continue;
            $value=json_decode((string)($row['setting_value']??''),true);
            if($key==='marketing.hero'){
                foreach($value['items']??[] as $slide)foreach(['desktop','mobile'] as $field)$this->addPath($slide[$field]??null,$paths);
            }else $this->addPath($value,$paths);
        }
    }

    public function capture(array $snapshot,int $databaseBytes,?int $limit=null):array
    {
        $limit=$limit??BackupLimits::effectiveBytes();
        if($databaseBytes>$limit)throw BackupLimits::limitError();
        $paths=[]; $this->references($snapshot,$paths);
        $files=[];$bytes=$databaseBytes;
        foreach(array_keys($paths) as $path){
            $file=$this->location($path);
            if(!is_file($file)||!is_readable($file))throw new BackupException('يوجد مرفق مسجل غير موجود على القرص. أصلحيه قبل إنشاء نسخة كاملة.');
            $size=filesize($file);
            if($size===false||$bytes+4*(int)ceil($size/3)+512>$limit)throw BackupLimits::limitError();
            BackupLimits::requireHeadroom($size,4);
            $body=file_get_contents($file);
            if(!is_string($body)||strlen($body)!==$size)throw new BackupException('تعذرت قراءة أحد المرفقات؛ أعيدي المحاولة.');
            $files[$path]=['sha256'=>hash('sha256',$body),'data'=>base64_encode($body)];
            $bytes+=strlen($files[$path]['data'])+512;
        }
        return $files;
    }

    /** Validate every media reference before touching the database or disk. */
    public function validate(array $snapshot,array $files):void
    {
        $paths=[];$this->references($snapshot,$paths);
        if(array_diff_key($paths,$files)||array_diff_key($files,$paths))throw new BackupException('قائمة المرفقات لا تطابق بيانات النسخة.');
        foreach($files as $path=>$entry){
            $file=$this->location($path);$body=base64_decode($entry['data']??'',true);
            if($body===false||!is_string($entry['sha256']??null)||!hash_equals($entry['sha256'],hash('sha256',$body)))
                throw new BackupException('تعذر التحقق من سلامة أحد المرفقات.');
            if(file_exists($file) && (!is_file($file)||!hash_equals($entry['sha256'],(string)hash_file('sha256',$file))))
                throw new BackupException('يوجد مرفق بالاسم نفسه ومحتوى مختلف. لن تتم الكتابة فوق ملفاتك.');
        }
    }

    /**
     * Only create missing files. Existing identical files are untouched.
     * Caller rolls back newly restored files if the DB transaction fails.
     */
    public function restoreMissing(array $files,array &$created):void
    {
        foreach($files as $path=>$entry){
            $file=$this->location($path);
            if(is_file($file)){
                if(!hash_equals($entry['sha256'],(string)hash_file('sha256',$file)))throw new BackupException('تغير مرفق أثناء الاستعادة.');
                continue;
            }
            $dir=dirname($file);
            if(!is_dir($dir)&&!mkdir($dir,0750,true)&&!is_dir($dir))throw new BackupException('تعذر إنشاء مجلد المرفق.');
            // Exclusive creation prevents replacing an existing upload.
            $stream=@fopen($file,'xb');
            if(!$stream)throw new BackupException('تعذر إنشاء ملف المرفق دون الكتابة فوق الملفات الموجودة.');
            $created[]=$file;
            try{
                $body=base64_decode($entry['data'],true);
                if($body===false||fwrite($stream,$body)!==strlen($body))throw new BackupException('تعذر استعادة المرفق.');
            }finally{fclose($stream);}
            if(!hash_equals($entry['sha256'],(string)hash_file('sha256',$file)))throw new BackupException('تعذر التحقق من المرفق المستعاد.');
        }
    }
}
