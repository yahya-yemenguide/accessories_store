<?php

namespace App\Models;

use App\Models\Base\Payment as BasePayment;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Payment extends BasePayment
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'account_number_snapshot',
        'approved_reference_key',
        'proof_path',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'exchange_rate_snapshot' => 'decimal:8',
        ];
    }

    public function reviewedByUser()
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'id');
    }

    public function paymentStatusHistory()
    {
        return $this->hasMany(PaymentStatusHistory::class, 'payment_id', 'id');
    }
}
