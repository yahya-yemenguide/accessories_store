<?php

namespace App\Models;

use App\Models\Base\Review as BaseReview;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Review extends BaseReview
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public function moderatedByUser()
    {
        return $this->belongsTo(User::class, 'moderated_by', 'id');
    }
}
