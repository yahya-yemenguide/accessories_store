<?php

namespace App\Models;

use App\Models\Base\OfferProduct as BaseOfferProduct;

class OfferProduct extends BaseOfferProduct
{
	protected $fillable = [
		'offer_id',
		'product_id',
		'target_role',
		'required_quantity'
	];
}
