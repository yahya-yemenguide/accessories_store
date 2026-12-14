<?php

namespace App\Models;

use App\Models\Base\MessageUserState as BaseMessageUserState;

class MessageUserState extends BaseMessageUserState
{
	protected $fillable = [
		'message_id',
		'user_id',
		'hidden_at'
	];
}
