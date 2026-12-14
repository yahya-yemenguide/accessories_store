<?php

namespace App\Models;

use App\Models\Base\StatusTransition as BaseStatusTransition;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class StatusTransition extends BaseStatusTransition
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'condition_rules' => 'array',
        ];
    }
}
