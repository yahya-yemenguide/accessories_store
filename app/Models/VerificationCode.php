<?php

namespace App\Models;

use App\Models\Base\VerificationCode as BaseVerificationCode;

class VerificationCode extends BaseVerificationCode
{
	protected $fillable = [
		'user_id',
		'purpose',
		'destination',
		'code_hash',
		'attempts',
		'max_attempts',
		'expires_at',
		'consumed_at'
	];
}
