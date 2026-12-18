<?php
namespace App\Services\Admin\System;

use App\Services\Shared\Sales\SalesRules;
use App\Services\Shared\System\PrivateSettings;
use Illuminate\Support\Carbon;

final class BackupHealth
{
    public function __construct(private PrivateSettings $settings,private SalesRules $rules) {}

    private function raw():array
    {
        $state=$this->settings->get('backup.health',[]);
        return is_array($state)?$state:[];
    }
    private function update(array $changes):void
    {
        $this->settings->put('backup.health',array_replace($this->raw(),$changes));
    }
    public function heartbeat():void
    {
        $s=$this->raw();$seen=$s['lastSeen']??null;
        if(!$seen||Carbon::parse($seen)->lte(now()->subMinutes(5)))$this->update(['lastSeen'=>now()->toISOString()]);
    }
    public function attemptedRecently():bool
    {
        $last=$this->raw()['lastAttempt']??null;
        return $last&&Carbon::parse($last)->gt(now()->subMinutes(60));
    }
    public function start():void
    {
        $this->update(['lastAttempt'=>now()->toISOString(),'status'=>'running','message'=>null]);
    }
    public function success():void
    {
        $this->update(['lastSuccess'=>now()->toISOString(),'status'=>'completed','message'=>null]);
    }
    public function failure(\Throwable $e):void
    {
        $this->update(['status'=>'failed','message'=>$e instanceof BackupException?$e->getMessage():'تعذر إنشاء النسخة. راجعي سجل Laravel ومساحة التخزين.']);
    }
    public function state():array
    {
        $s=$this->raw();$enabled=(bool)$this->rules->setting('backup.auto_enabled',false);
        $online=isset($s['lastSeen'])&&Carbon::parse($s['lastSeen'])->gt(now()->subMinutes(15));
        $warning=null;
        if($enabled){
            if(($s['status']??null)==='failed')$warning='فشل آخر نسخ تلقائي: '.($s['message']??'راجعي سجل التطبيق.');
            elseif(!$online)$warning='لم يتم رصد تشغيل المجدول مؤخرًا. تحققي من مهمة schedule:run على الخادم.';
            elseif(($s['status']??null)==='running'&&isset($s['lastAttempt'])&&Carbon::parse($s['lastAttempt'])->lte(now()->subMinutes(60)))$warning='لم يكتمل آخر نسخ تلقائي. تحققي من سجل التطبيق ومساحة التخزين.';
        }
        return ['enabled'=>$enabled,'schedulerOnline'=>$online,'lastSeen'=>$s['lastSeen']??null,
            'lastAttempt'=>$s['lastAttempt']??null,'lastSuccess'=>$s['lastSuccess']??null,
            'status'=>$s['status']??'idle','warning'=>$warning,'limitMiB'=>(int)(BackupLimits::effectiveBytes()/BackupLimits::MIB),'configuredLimitMiB'=>(int)(BackupLimits::configuredBytes()/BackupLimits::MIB)];
    }
}
