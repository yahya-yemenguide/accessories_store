<?php

namespace App\Services\Front\Customer;

use Illuminate\Support\Facades\DB;

final class CustomerPreferences
{
    private function decode(?string $json): array
    {
        return (array) json_decode($json ?? '', true);
    }

    public function get(int $userId): array
    {
        $row = DB::table('user_preferences')->where('user_id', $userId)->first();
        $notifications = $this->decode($row?->notification_preferences);
        $theme = $row?->theme ?? 'light';
        $currency = match ($row?->currency_code) {
            'SAR' => 'SAR',
            'USD' => 'USD',
            default => $row?->exchange_market === 'south' ? 'YER-ADE' : 'YER-SAN',
        };
        return [
            'theme' => in_array($theme, ['light','dark','system'], true) ? $theme : 'light',
            'language' => 'ar',
            'currency' => $currency,
            'digits' => $row?->digits_format === 'latin' ? 'latn' : 'arab',
            'offers' => (bool) ($notifications['offers'] ?? false),
            'newProducts' => (bool) ($notifications['newProducts'] ?? false),
        ];
    }

    public function save(int $userId, array $changes): array
    {
        return DB::transaction(function () use ($userId, $changes) {
            DB::table('users')->where('id', $userId)->lockForUpdate()->first();
            $row = DB::table('user_preferences')->where('user_id', $userId)->first();
            $current = array_replace($this->get($userId), $changes);
            $notices = array_replace($this->decode($row?->notification_preferences), [
                'orders' => true, 'messages' => true,
                'offers' => $current['offers'], 'newProducts' => $current['newProducts'],
            ]);
            $values = [
                'theme' => $current['theme'], 'language' => 'ar',
                'currency_code' => in_array($current['currency'], ['SAR','USD'], true) ? $current['currency'] : 'YER',
                'exchange_market' => $current['currency'] === 'YER-ADE' ? 'south' : 'north',
                'digits_format' => $current['digits'] === 'latn' ? 'latin' : 'arabic',
                'notification_preferences' => json_encode($notices, JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ];
            if ($row) {
                DB::table('user_preferences')->where('user_id', $userId)->update($values);
            } else {
                DB::table('user_preferences')->insert($values + ['user_id' => $userId, 'created_at' => now()]);
            }
            return $this->get($userId);
        });
    }
}
