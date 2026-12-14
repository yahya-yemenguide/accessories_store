<?php

namespace App\Models;

use App\Models\Base\VerificationCode as BaseVerificationCode;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class VerificationCode extends BaseVerificationCode
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'code_hash',
        'destination',
    ];
}
