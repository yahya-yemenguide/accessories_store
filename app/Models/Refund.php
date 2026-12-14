<?php

namespace App\Models;

use App\Models\Base\Refund as BaseRefund;

class Refund extends BaseRefund
{
	protected $fillable = [
		'order_id',
		'payment_id',
		'return_request_id',
		'refund_number',
		'amount',
		'currency_code',
		'status_id',
		'refund_method',
		'transaction_reference',
		'proof_path',
		'reason',
		'processed_by',
		'processed_at'
	];
}
