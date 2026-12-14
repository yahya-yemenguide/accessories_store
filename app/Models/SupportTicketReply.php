<?php

namespace App\Models;

use App\Models\Base\SupportTicketReply as BaseSupportTicketReply;

class SupportTicketReply extends BaseSupportTicketReply
{
	protected $fillable = [
		'ticket_id',
		'sender_id',
		'reply_text',
		'attachment_path',
		'is_internal_note',
		'sent_at'
	];
}
