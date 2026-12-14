<?php

namespace App\Models;

use App\Models\Base\NotificationTemplate as BaseNotificationTemplate;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class NotificationTemplate extends BaseNotificationTemplate
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'available_variables' => 'array',
        ];
    }

    public function updatedByUser()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }
}
