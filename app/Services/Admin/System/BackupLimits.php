<?php

namespace App\Services\Admin\System;

final class BackupLimits
{
    public const MIB=1048576;
    public const MAX_MIB=120;
    private const RESERVE=16*self::MIB;

    public static function configuredBytes():int
    {
        return max(1,min(self::MAX_MIB,(int)config('dar_backup.max_payload_mib',60)))*self::MIB;
    }

    public static function memoryBytes(?string $raw=null):?int
    {
        $raw=trim($raw??(string)ini_get('memory_limit'));
        if($raw==='-1')return null;
        if(!preg_match('/^(\d+)\s*([KMG]?)$/iD',$raw,$m))return 128*self::MIB;
        $scale=match(strtoupper($m[2]??'')){'K'=>1024,'M'=>self::MIB,'G'=>1073741824,default=>1};
        $n=(int)$m[1];return $n>intdiv(PHP_INT_MAX,$scale)?PHP_INT_MAX:$n*$scale;
    }

    /** Reserve memory for PHP arrays, base64, JSON and authenticated encryption copies. */
    public static function effectiveBytes(?int $memory=null,?int $used=null):int
    {
        $memory=$memory??self::memoryBytes();$used=$used??memory_get_usage(true);
        if($memory===null)return self::configuredBytes();
        return min(self::configuredBytes(),max(0,intdiv(max(0,$memory-$used-self::RESERVE),8)));
    }

    public static function archiveBytes():int
    {
        // CBC ciphertext -> base64 in Laravel's JSON -> outer base64. Allow format overhead.
        return 2*self::MAX_MIB*self::MIB+self::MIB;
    }

    public static function requireHeadroom(int $bytes,int $copies=1):void
    {
        $memory=self::memoryBytes();
        if($memory!==null && ($bytes<0 || $bytes>intdiv(max(0,$memory-memory_get_usage(true)-self::RESERVE),max(1,$copies))))
            throw new BackupException('ذاكرة PHP المتاحة لا تكفي لهذه النسخة؛ استخدمي PHP CLI بذاكرة مناسبة أو النسخ الكامل من الاستضافة.');
    }

    public static function limitError():BackupException
    {
        return new BackupException('تجاوزت البيانات والمرفقات الحد الآمن لهذه العملية. تحققي من حد النسخ وذاكرة PHP أو استخدمي النسخ الكامل من الاستضافة.');
    }
}
