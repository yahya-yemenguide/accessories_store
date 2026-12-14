<?php

namespace App\Models;

use App\Models\Base\ConversationParticipant as BaseConversationParticipant;

class ConversationParticipant extends BaseConversationParticipant
{
	protected $fillable = [
		'conversation_id',
		'user_id',
		'last_read_message_id',
		'last_read_at',
		'is_pinned',
		'is_archived',
		'joined_at'
	];
}
