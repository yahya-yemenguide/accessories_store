<?php

namespace App\Models;

use App\Models\Base\ContentPage as BaseContentPage;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class ContentPage extends BaseContentPage
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public function updatedByUser()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
