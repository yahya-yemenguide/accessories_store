<?php

namespace App\Models;

use App\Models\Base\ReturnRequest as BaseReturnRequest;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class ReturnRequest extends BaseReturnRequest
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'replacement_unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'replacement_unit_price' => 'decimal:2',
            'replacement_unit_cost' => 'decimal:2',
            'original_value' => 'decimal:2',
            'price_difference' => 'decimal:2',
        ];
    }

    public function requestedByUser()
    {
        return $this->belongsTo(User::class, 'requested_by', 'id');
    }

    public function processedByUser()
    {
        return $this->belongsTo(User::class, 'processed_by', 'id');
    }

    public function returnStatusHistory()
    {
        return $this->hasMany(ReturnStatusHistory::class, 'return_request_id', 'id');
    }
}
