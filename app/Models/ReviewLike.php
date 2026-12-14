<?php

namespace App\Models;

use App\Models\Base\ReviewLike as BaseReviewLike;

class ReviewLike extends BaseReviewLike
{
	protected $fillable = [
		'review_id',
		'user_id'
	];
}
