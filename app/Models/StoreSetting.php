<?php

namespace App\Models;

use App\Models\Base\StoreSetting as BaseStoreSetting;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class StoreSetting extends BaseStoreSetting
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'setting_value',
    ];

    protected function casts(): array
    {
        return [
            'setting_value' => 'array',
        ];
    }

    public function updatedByUser()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }
}
