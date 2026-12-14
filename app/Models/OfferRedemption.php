<?php

namespace App\Models;

use App\Models\Base\OfferRedemption as BaseOfferRedemption;

class OfferRedemption extends BaseOfferRedemption
{
	protected $fillable = [
		'offer_id',
		'user_id',
		'order_id',
		'coupon_code_snapshot',
		'status_id',
		'redeemed_at',
		'released_at'
	];
}
