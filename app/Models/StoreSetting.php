<?php

namespace App\Models;

use App\Models\Base\StoreSetting as BaseStoreSetting;

class StoreSetting extends BaseStoreSetting
{
	protected $fillable = [
		'setting_group',
		'setting_key',
		'setting_value',
		'value_type',
		'label',
		'description',
		'is_public',
		'updated_by'
	];
}
