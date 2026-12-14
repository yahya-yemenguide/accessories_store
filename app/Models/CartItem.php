<?php

namespace App\Models;

use App\Models\Base\CartItem as BaseCartItem;

class CartItem extends BaseCartItem
{
	protected $fillable = [
		'cart_id',
		'variant_id',
		'quantity',
		'is_selected',
		'added_at'
	];
}
