<?php

namespace App\Models;

use App\Models\Base\ExchangeRate as BaseExchangeRate;

class ExchangeRate extends BaseExchangeRate
{
	protected $fillable = [
		'base_currency',
		'quote_currency',
		'market',
		'rate',
		'source_type',
		'source_name',
		'effective_at',
		'created_by'
	];
}
