<?php

namespace App\Models;

use App\Models\Base\Product as BaseProduct;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Product extends BaseProduct
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'cost_price',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
        ];
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
