<?php

namespace App\Models;

use App\Models\Base\AuthIdentity as BaseAuthIdentity;

class AuthIdentity extends BaseAuthIdentity
{
	protected $fillable = [
		'user_id',
		'provider',
		'provider_user_id',
		'provider_email',
		'last_used_at'
	];
}
