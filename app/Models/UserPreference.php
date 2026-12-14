<?php

namespace App\Models;

use App\Models\Base\UserPreference as BaseUserPreference;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class UserPreference extends BaseUserPreference
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'notification_preferences' => 'array',
            'interface_preferences' => 'array',
        ];
    }
}
