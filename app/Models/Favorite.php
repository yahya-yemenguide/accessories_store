<?php

namespace App\Models;

use App\Models\Base\Favorite as BaseFavorite;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Favorite extends BaseFavorite
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public $timestamps = true;
    public const UPDATED_AT = null;
}
