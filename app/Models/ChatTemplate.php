<?php

namespace App\Models;

use App\Models\Base\ChatTemplate as BaseChatTemplate;

class ChatTemplate extends BaseChatTemplate
{
	protected $fillable = [
		'template_type',
		'title',
		'trigger_text',
		'response_text',
		'sort_order',
		'is_active',
		'created_by'
	];
}
