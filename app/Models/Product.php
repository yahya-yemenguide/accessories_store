<?php

namespace App\Models;

use App\Models\Base\Product as BaseProduct;

class Product extends BaseProduct
{
	protected $fillable = [
		'category_id',
		'name',
		'slug',
		'sku',
		'description',
		'material',
		'specifications',
		'cost_price',
		'selling_price',
		'low_stock_threshold',
		'is_featured',
		'is_visible',
		'status_id',
		'published_at',
		'created_by'
	];
}
