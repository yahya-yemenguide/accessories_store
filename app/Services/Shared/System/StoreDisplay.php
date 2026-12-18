<?php

namespace App\Services\Shared\System;

use App\Services\Shared\Sales\SalesRules;
use App\Services\Front\Customer\CustomerPreferences;
use App\Services\Front\Auth\CustomerAccess;
use Illuminate\Support\Carbon;

final class StoreDisplay
{
    public function __construct(private SalesRules $rules) {}

    public function data(): array
    {
        $base = config('dar_integrations.price_market') === 'south' ? 'south' : 'north';
        $rates = (array) $this->rules->setting('financial.rates', []);
        $public = [];
        $valid = true;
        // Only fresh automatic quotes are used. Manual quotes remain valid until the admin replaces them.
        if (($rates['source'] ?? '') === 'automatic') {
            try { $valid = isset($rates['asOf']) && Carbon::parse($rates['asOf'])->gte(now()->subHours((int) config('dar_integrations.rates.max_age_hours',48))); }
            catch (\Throwable $e) { $valid = false; }
        }
        foreach (['northUsd','northSar','southUsd','southSar'] as $key) {
            $n = $rates[$key] ?? null;
            $public[$key] = $valid && is_numeric($n) && is_finite((float)$n) && $n >= 0.01 && $n <= 100000 ? (float)$n : null;
        }
        $user = auth()->user();
        $prefs = $user && app(CustomerAccess::class)->allowed($user)
            ? app(CustomerPreferences::class)->get((int)$user->id)
            : ['digits'=>'arab','currency'=>in_array($rates['currency']??null,['SAR','USD'],true) ? $rates['currency'] : ($base==='south'?'YER-ADE':'YER-SAN')];
        return ['base'=>$base,'rates'=>$public,'currency'=>$prefs['currency'],'digits'=>$prefs['digits']];
    }

    public function original(mixed $value, int $precision = 2): string
    {
        $d = $this->data();
        $n = number_format((float)$value,$precision);
        if ($d['digits'] === 'arab') $n = strtr($n, ['0'=>'٠','1'=>'١','2'=>'٢','3'=>'٣','4'=>'٤','5'=>'٥','6'=>'٦','7'=>'٧','8'=>'٨','9'=>'٩',','=>'٬','.'=>'٫']);
        return $n.' ر.ي';
    }
}
