<?php

namespace App\Models;

use App\Models\Base\WalletAccount as BaseWalletAccount;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class WalletAccount extends BaseWalletAccount
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
