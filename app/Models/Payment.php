<?php

namespace App\Models;

use App\Models\Base\Payment as BasePayment;

class Payment extends BasePayment
{
	protected $fillable = [
		'order_id',
		'return_request_id',
		'attempt_number',
		'wallet_account_id',
		'method',
		'status_id',
		'amount',
		'currency_code',
		'exchange_rate_snapshot',
		'transfer_reference',
		'approved_reference_key',
		'proof_path',
		'wallet_name_snapshot',
		'account_number_snapshot',
		'submitted_at',
		'reviewed_by',
		'reviewed_at',
		'paid_at',
		'rejection_reason'
	];
}
