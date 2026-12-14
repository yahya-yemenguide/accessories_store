<?php

namespace App\Models;

use App\Models\Base\ReturnStatusHistory as BaseReturnStatusHistory;

class ReturnStatusHistory extends BaseReturnStatusHistory
{
	protected $fillable = [
		'return_request_id',
		'from_status_id',
		'to_status_id',
		'changed_by',
		'note'
	];
}
