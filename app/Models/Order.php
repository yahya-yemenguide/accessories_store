<?php

namespace App\Models;

use App\Models\Base\Order as BaseOrder;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Order extends BaseOrder
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'exchange_rate_snapshot' => 'decimal:8',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'delivery_discount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'address_snapshot' => 'array',
        ];
    }

    public function appointmentConfirmedByUser()
    {
        return $this->belongsTo(User::class, 'appointment_confirmed_by', 'id');
    }

    public function orderStatusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id', 'id');
    }
}
