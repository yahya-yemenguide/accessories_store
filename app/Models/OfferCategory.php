<?php

namespace App\Models;

use App\Models\Base\OfferCategory as BaseOfferCategory;

class OfferCategory extends BaseOfferCategory
{
	protected $fillable = [
		'offer_id',
		'category_id'
	];
}
