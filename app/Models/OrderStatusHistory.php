<?php

namespace App\Models;

use App\Models\Base\OrderStatusHistory as BaseOrderStatusHistory;

class OrderStatusHistory extends BaseOrderStatusHistory
{
	protected $fillable = [
		'order_id',
		'from_status_id',
		'to_status_id',
		'changed_by',
		'note'
	];
}
