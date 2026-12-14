<?php

namespace App\Models;

use App\Models\Base\AuditLog as BaseAuditLog;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class AuditLog extends BaseAuditLog
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'ip_address',
        'new_values',
        'old_values',
        'request_id',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public $timestamps = true;
    public const UPDATED_AT = null;
}
