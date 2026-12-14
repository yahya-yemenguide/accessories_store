<?php

namespace App\Models;

use App\Models\Base\AuditLog as BaseAuditLog;

class AuditLog extends BaseAuditLog
{
	protected $fillable = [
		'actor_id',
		'action_code',
		'entity_type',
		'entity_id',
		'old_values',
		'new_values',
		'description',
		'result',
		'ip_address',
		'user_agent',
		'request_id'
	];
}
