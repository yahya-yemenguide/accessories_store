<?php

namespace App\Models;

use App\Models\Base\ContentPageBlock as BaseContentPageBlock;

class ContentPageBlock extends BaseContentPageBlock
{
	protected $fillable = [
		'page_id',
		'parent_id',
		'block_type',
		'title',
		'block_data',
		'sort_order',
		'is_visible'
	];
}
