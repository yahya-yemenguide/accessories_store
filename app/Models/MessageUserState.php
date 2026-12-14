<?php

namespace App\Models;

use App\Models\Base\MessageUserState as BaseMessageUserState;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class MessageUserState extends BaseMessageUserState
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
