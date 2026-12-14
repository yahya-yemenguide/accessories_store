<?php

namespace App\Models;

use App\Models\Base\WalletAccount as BaseWalletAccount;

class WalletAccount extends BaseWalletAccount
{
	protected $fillable = [
		'wallet_id',
		'account_name',
		'account_number',
		'instructions',
		'sort_order',
		'is_active'
	];
}
