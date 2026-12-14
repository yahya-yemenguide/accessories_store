<?php

namespace App\Models;

use App\Models\Base\CustomerAddress as BaseCustomerAddress;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class CustomerAddress extends BaseCustomerAddress
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
