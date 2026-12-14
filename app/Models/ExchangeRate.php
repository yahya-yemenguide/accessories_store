<?php

namespace App\Models;

use App\Models\Base\ExchangeRate as BaseExchangeRate;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class ExchangeRate extends BaseExchangeRate
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:8',
        ];
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
