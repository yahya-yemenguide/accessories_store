<?php

namespace App\Models;

use App\Models\Base\Invoice as BaseInvoice;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Invoice extends BaseInvoice
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'snapshot_data',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'snapshot_data' => 'array',
        ];
    }

    public function issuedByUser()
    {
        return $this->belongsTo(User::class, 'issued_by', 'id');
    }
}
