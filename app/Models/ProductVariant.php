<?php

namespace App\Models;

use App\Models\Base\ProductVariant as BaseProductVariant;

class ProductVariant extends BaseProductVariant
{
	protected $fillable = [
		'product_id',
		'color_id',
		'size_id',
		'sku',
		'stock_quantity',
		'cost_price',
		'selling_price',
		'low_stock_threshold',
		'is_active'
	];
}
