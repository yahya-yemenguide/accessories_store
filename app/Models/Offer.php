<?php

namespace App\Models;

use App\Models\Base\Offer as BaseOffer;

class Offer extends BaseOffer
{
	protected $fillable = [
		'name',
		'code',
		'description',
		'offer_type',
		'discount_type',
		'discount_value',
		'coupon_code',
		'minimum_order',
		'maximum_discount',
		'buy_quantity',
		'reward_quantity',
		'reward_method',
		'reward_value',
		'bundle_price',
		'usage_limit',
		'once_per_customer',
		'priority',
		'is_stackable',
		'starts_at',
		'ends_at',
		'status_id',
		'is_visible',
		'artwork_path',
		'ended_at',
		'created_by'
	];
}
