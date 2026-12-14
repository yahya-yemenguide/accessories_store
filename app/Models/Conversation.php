<?php

namespace App\Models;

use App\Models\Base\Conversation as BaseConversation;

class Conversation extends BaseConversation
{
	protected $fillable = [
		'customer_id',
		'order_id',
		'subject',
		'status_id',
		'assigned_to',
		'last_message_at',
		'closed_at'
	];
}
