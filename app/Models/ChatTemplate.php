<?php

namespace App\Models;

use App\Models\Base\ChatTemplate as BaseChatTemplate;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class ChatTemplate extends BaseChatTemplate
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
