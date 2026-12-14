<?php

namespace App\Models;

use App\Models\Base\SupportTicket as BaseSupportTicket;

class SupportTicket extends BaseSupportTicket
{
	protected $fillable = [
		'ticket_number',
		'user_id',
		'order_id',
		'sender_name',
		'sender_phone',
		'sender_email',
		'ticket_type',
		'subject',
		'message',
		'status_id',
		'priority',
		'assigned_to',
		'closed_at'
	];
}
