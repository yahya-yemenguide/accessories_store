<?php

namespace App\Models;

use App\Models\Base\Advertisement as BaseAdvertisement;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Advertisement extends BaseAdvertisement
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
