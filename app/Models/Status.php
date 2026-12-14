<?php

namespace App\Models;

use App\Models\Base\Status as BaseStatus;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Status extends BaseStatus
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
