<?php

namespace App\Models;

use App\Models\Base\Order as BaseOrder;

class Order extends BaseOrder
{
	protected $fillable = [
		'order_number',
		'user_id',
		'source_cart_id',
		'status_id',
		'payment_status_id',
		'payment_method',
		'currency_code',
		'display_currency',
		'exchange_rate_id',
		'exchange_rate_snapshot',
		'exchange_market',
		'subtotal',
		'discount_total',
		'delivery_fee',
		'delivery_discount',
		'grand_total',
		'notes',
		'cancellation_reason',
		'idempotency_key',
		'confirmed_at',
		'delivered_at',
		'cancelled_at',
		'delivery_method',
		'customer_address_id',
		'recipient_name',
		'recipient_phone',
		'recipient_phone_alt',
		'region_id',
		'area_id',
		'address_snapshot',
		'schedule_mode',
		'requested_at',
		'appointment_confirmed_at',
		'pickup_location',
		'delivery_notes',
		'appointment_confirmed_by',
		'dispatched_at',
		'received_at'
	];
}
