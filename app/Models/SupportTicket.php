<?php

namespace App\Models;

use App\Models\Base\SupportTicket as BaseSupportTicket;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class SupportTicket extends BaseSupportTicket
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public function assignedToUser()
    {
        return $this->belongsTo(User::class, 'assigned_to', 'id');
    }
}
