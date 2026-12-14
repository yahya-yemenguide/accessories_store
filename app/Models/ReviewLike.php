<?php

namespace App\Models;

use App\Models\Base\ReviewLike as BaseReviewLike;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class ReviewLike extends BaseReviewLike
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public $timestamps = true;
    public const UPDATED_AT = null;
}
