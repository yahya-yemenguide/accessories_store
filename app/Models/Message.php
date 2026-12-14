<?php

namespace App\Models;

use App\Models\Base\Message as BaseMessage;

class Message extends BaseMessage
{
	protected $fillable = [
		'conversation_id',
		'sender_id',
		'sender_type',
		'reply_to_id',
		'order_id',
		'message_type',
		'message_body',
		'attachment_path',
		'attachment_name',
		'attachment_mime',
		'attachment_size',
		'edited_at',
		'deleted_for_everyone_at',
		'sent_at'
	];
}
