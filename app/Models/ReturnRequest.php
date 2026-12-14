<?php

namespace App\Models;

use App\Models\Base\ReturnRequest as BaseReturnRequest;

class ReturnRequest extends BaseReturnRequest
{
	protected $fillable = [
		'return_number',
		'order_item_id',
		'requested_by',
		'conversation_id',
		'type',
		'status_id',
		'quantity',
		'reason',
		'replacement_variant_id',
		'replacement_quantity',
		'replacement_name_snapshot',
		'replacement_unit_price',
		'replacement_unit_cost',
		'original_value',
		'price_difference',
		'condition',
		'restocked_quantity',
		'admin_note',
		'processed_by',
		'received_at',
		'completed_at'
	];
}
