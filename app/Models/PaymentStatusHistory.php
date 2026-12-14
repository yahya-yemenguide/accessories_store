<?php

namespace App\Models;

use App\Models\Base\PaymentStatusHistory as BasePaymentStatusHistory;

class PaymentStatusHistory extends BasePaymentStatusHistory
{
	protected $fillable = [
		'payment_id',
		'from_status_id',
		'to_status_id',
		'changed_by',
		'note'
	];
}
