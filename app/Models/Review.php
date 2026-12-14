<?php

namespace App\Models;

use App\Models\Base\Review as BaseReview;

class Review extends BaseReview
{
	protected $fillable = [
		'user_id',
		'product_id',
		'order_item_id',
		'parent_id',
		'review_type',
		'rating',
		'body',
		'image_path',
		'status_id',
		'is_pinned',
		'moderated_by',
		'moderated_at',
		'moderation_reason',
		'edited_at'
	];
}
