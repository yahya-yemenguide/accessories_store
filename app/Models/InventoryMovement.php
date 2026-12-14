<?php

namespace App\Models;

use App\Models\Base\InventoryMovement as BaseInventoryMovement;

class InventoryMovement extends BaseInventoryMovement
{
	protected $fillable = [
		'variant_id',
		'movement_type',
		'quantity_delta',
		'quantity_before',
		'quantity_after',
		'unit_cost',
		'order_item_id',
		'return_request_id',
		'reason',
		'performed_by'
	];
}
