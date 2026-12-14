<?php

namespace App\Models;

use App\Models\Base\Message as BaseMessage;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Message extends BaseMessage
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
