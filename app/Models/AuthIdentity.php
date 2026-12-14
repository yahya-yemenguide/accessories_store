<?php

namespace App\Models;

use App\Models\Base\AuthIdentity as BaseAuthIdentity;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class AuthIdentity extends BaseAuthIdentity
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'provider_email',
        'provider_user_id',
    ];
}
