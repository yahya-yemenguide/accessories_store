<?php

namespace App\Models;

use App\Models\Base\Wallet as BaseWallet;

class Wallet extends BaseWallet
{
	protected $fillable = [
		'name',
		'code',
		'logo',
		'description',
		'sort_order',
		'is_active'
	];
}
