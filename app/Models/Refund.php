<?php

namespace App\Models;

use App\Models\Base\Refund as BaseRefund;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Refund extends BaseRefund
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function processedByUser()
    {
        return $this->belongsTo(User::class, 'processed_by', 'id');
    }
}
