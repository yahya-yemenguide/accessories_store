<?php

namespace App\Models;

use App\Models\Base\Wallet as BaseWallet;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Wallet extends BaseWallet
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
