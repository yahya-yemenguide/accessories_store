<?php

namespace App\Models;

use App\Models\Base\ContentPageBlock as BaseContentPageBlock;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class ContentPageBlock extends BaseContentPageBlock
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'block_data' => 'array',
        ];
    }
}
