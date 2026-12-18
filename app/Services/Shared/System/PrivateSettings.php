<?php

namespace App\Services\Shared\System;

use Illuminate\Support\Facades\DB;

final class PrivateSettings
{
    public function get(string $key, mixed $default = null): mixed
    {
        $value = DB::table('store_settings')->where('setting_key', $key)->value('setting_value');
        return $value === null ? $default : json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    public function put(string $key, mixed $value): void
    {
        DB::table('store_settings')->upsert([[
            'setting_key' => $key, 'setting_group' => explode('.', $key)[0],
            'setting_value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'value_type' => 'json', 'label' => 'حالة التكامل الداخلي', 'is_public' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]], ['setting_key'], ['setting_value', 'is_public', 'updated_at']);
    }
}
