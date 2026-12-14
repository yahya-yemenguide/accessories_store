<?php

namespace App\Models;

use App\Models\Base\ContentPage as BaseContentPage;

class ContentPage extends BaseContentPage
{
	protected $fillable = [
		'title',
		'slug',
		'description',
		'template_key',
		'status_id',
		'seo_title',
		'seo_description',
		'is_system',
		'published_at',
		'created_by',
		'updated_by'
	];
}
