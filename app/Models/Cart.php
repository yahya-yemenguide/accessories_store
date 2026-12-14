<?php

namespace App\Models;

use App\Models\Base\Cart as BaseCart;

class Cart extends BaseCart
{
	protected $fillable = [
		'user_id',
		'guest_token_hash',
		'status_id',
		'last_activity_at',
		'expires_at'
	];
}
