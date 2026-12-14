<?php

namespace App\Models;

use App\Models\Base\InventoryMovement as BaseInventoryMovement;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class InventoryMovement extends BaseInventoryMovement
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'unit_cost',
    ];

    protected function casts(): array
    {
        return [
            'unit_cost' => 'decimal:2',
        ];
    }

    public $timestamps = true;
    public const UPDATED_AT = null;

    public function performedByUser()
    {
        return $this->belongsTo(User::class, 'performed_by', 'id');
    }
}
