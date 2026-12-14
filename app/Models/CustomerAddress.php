<?php

namespace App\Models;

use App\Models\Base\CustomerAddress as BaseCustomerAddress;

class CustomerAddress extends BaseCustomerAddress
{
	protected $fillable = [
		'user_id',
		'label',
		'country',
		'region_id',
		'area_id',
		'city',
		'district',
		'street',
		'landmark',
		'building',
		'floor',
		'apartment',
		'notes',
		'is_default'
	];
}
