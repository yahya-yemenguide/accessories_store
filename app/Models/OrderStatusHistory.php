<?php

namespace App\Models;

use App\Models\Base\OrderStatusHistory as BaseOrderStatusHistory;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class OrderStatusHistory extends BaseOrderStatusHistory
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public $timestamps = true;
    public const UPDATED_AT = null;

    public function changedByUser()
    {
        return $this->belongsTo(User::class, 'changed_by', 'id');
    }
}
