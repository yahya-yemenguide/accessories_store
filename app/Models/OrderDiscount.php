<?php

namespace App\Models;

use App\Models\Base\OrderDiscount as BaseOrderDiscount;

class OrderDiscount extends BaseOrderDiscount
{
	protected $fillable = [
		'order_id',
		'order_item_id',
		'offer_id',
		'redemption_id',
		'offer_name_snapshot',
		'discount_scope',
		'discount_type',
		'discount_value',
		'discount_amount',
		'rule_snapshot'
	];
}
