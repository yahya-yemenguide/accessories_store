<?php

namespace App\Models;

use App\Models\Base\Advertisement as BaseAdvertisement;

class Advertisement extends BaseAdvertisement
{
	protected $fillable = [
		'title',
		'description',
		'media_type',
		'media_path',
		'thumbnail_path',
		'destination_type',
		'target_product_id',
		'target_category_id',
		'target_offer_id',
		'target_page_id',
		'button_text',
		'device_type',
		'sort_order',
		'starts_at',
		'ends_at',
		'status_id',
		'created_by',
		'impressions',
		'clicks'
	];
}
