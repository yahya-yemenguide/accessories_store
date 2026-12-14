<?php

namespace App\Models;

use App\Models\Base\ConversationParticipant as BaseConversationParticipant;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class ConversationParticipant extends BaseConversationParticipant
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
