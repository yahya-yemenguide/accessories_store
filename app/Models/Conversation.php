<?php

namespace App\Models;

use App\Models\Base\Conversation as BaseConversation;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Conversation extends BaseConversation
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public function assignedToUser()
    {
        return $this->belongsTo(User::class, 'assigned_to', 'id');
    }
}
