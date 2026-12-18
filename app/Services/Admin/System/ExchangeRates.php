<?php

namespace App\Services\Admin\System;

use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Carbon;
use RuntimeException;

final class ExchangeRates
{
    public const KEYS = ['northUsd','northSar','southUsd','southSar'];

    public function __construct(private SalesRules $rules) {}

    public function configured(): bool
    {
        $url = (string) config('dar_integrations.rates.url');
        $parts = parse_url($url);
        return is_array($parts) && ($parts['scheme'] ?? '') === 'https' &&
            !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) &&
            !isset($parts['fragment']);
    }

    /** The server operator configures the trusted HTTPS feed, never an HTTP request parameter. */
    public function refresh(bool $automatic = false): bool
    {
        $before = $this->rules->setting('financial.rates', []);
        if ($automatic && empty($before['auto'])) return false;
        if (!$this->configured()) throw new RuntimeException('لم يتم ضبط مصدر أسعار الصرف.');
        try {
            $http = Http::acceptJson()->timeout(12)->connectTimeout(5)->withoutRedirecting();
            if ($token = config('dar_integrations.rates.token')) $http = $http->withToken($token);
            $response = $http->get(config('dar_integrations.rates.url'));
            if (!$response->successful() || strlen($response->body()) > 16384) throw new RuntimeException();
            $input = $response->json();
            if (!is_array($input) || !is_string($input['asOf'] ?? null) ||
                !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', $input['asOf'])) throw new RuntimeException();
            $asOf = Carbon::parse($input['asOf']);
            if ($asOf->gt(now()->addMinutes(5)) || $asOf->lt(now()->subHours((int) config('dar_integrations.rates.max_age_hours',48)))) throw new RuntimeException();
            $rates = [];
            foreach (self::KEYS as $key) {
                $value = $input[$key] ?? null;
                if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0.01 || (float) $value > 100000) throw new RuntimeException();
                $rates[$key] = round((float) $value, 2);
            }
        } catch (\Throwable $e) {
            // Do not disclose URLs, tokens, or raw upstream responses.
            throw new RuntimeException('تعذر جلب أسعار حديثة وصحيحة. بقيت الأسعار المحفوظة كما هي.');
        }
        DB::transaction(function () use ($before, $rates, $asOf, $automatic) {
            $row = DB::table('store_settings')->where('setting_key','financial.rates')->lockForUpdate()->first();
            $current = $row ? json_decode($row->setting_value,true,512,JSON_THROW_ON_ERROR) : [];
            if ($current !== $before || ($automatic && empty($current['auto']))) throw new RuntimeException('تغيرت إعدادات الأسعار أثناء التحديث؛ أعيدي المحاولة.');
            if (isset($current['asOf']) && $asOf->lte(Carbon::parse($current['asOf']))) return;
            $next = array_replace(['currency'=>'YER','auto'=>false], $current, $rates, ['source'=>'automatic','asOf'=>$asOf->toISOString(),'updated'=>now()->toISOString()]);
            DB::table('store_settings')->updateOrInsert(['setting_key'=>'financial.rates'], [
                'setting_group'=>'financial','setting_value'=>json_encode($next,JSON_THROW_ON_ERROR),
                'value_type'=>'json','label'=>'أسعار الصرف','is_public'=>true,'updated_at'=>now(),
            ]);
        });
        return true;
    }
}
