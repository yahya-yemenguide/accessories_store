<?php

namespace App\Models;

use App\Models\Base\ContentSection as BaseContentSection;

class ContentSection extends BaseContentSection
{
	protected $fillable = [
		'section_key',
		'page_id',
		'component_type',
		'title',
		'subtitle',
		'description',
		'content_data',
		'sort_order',
		'is_visible',
		'schema_version',
		'updated_by'
	];
}
