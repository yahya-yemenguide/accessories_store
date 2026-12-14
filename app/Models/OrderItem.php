<?php

namespace App\Models;

use App\Models\Base\OrderItem as BaseOrderItem;

class OrderItem extends BaseOrderItem
{
	protected $fillable = [
		'order_id',
		'variant_id',
		'product_name',
		'sku_snapshot',
		'color_name',
		'size_name',
		'image_path_snapshot',
		'quantity',
		'unit_cost',
		'unit_price',
		'discount_amount',
		'line_total',
		'is_gift'
	];
}
