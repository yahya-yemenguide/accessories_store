<?php

namespace App\Models;

use App\Models\Base\StatusGroup as BaseStatusGroup;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class StatusGroup extends BaseStatusGroup
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
