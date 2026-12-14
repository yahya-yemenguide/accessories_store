<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class InventoryMovement
 * 
 * @property int $id
 * @property int $variant_id
 * @property string $movement_type
 * @property int $quantity_delta
 * @property int $quantity_before
 * @property int $quantity_after
 * @property float|null $unit_cost
 * @property int|null $order_item_id
 * @property int|null $return_request_id
 * @property string|null $reason
 * @property int|null $performed_by
 * @property Carbon $created_at
 * 
 * @property ProductVariant $variant
 * @property ReturnRequest|null $return_request
 * @property OrderItem|null $order_item
 *
 * @package App\Models\Base
 */
class InventoryMovement extends Model
{
    protected $table = 'inventory_movements';
    public $timestamps = false;

    protected $casts = [
        'variant_id' => 'int',
        'quantity_delta' => 'int',
        'quantity_before' => 'int',
        'quantity_after' => 'int',
        'unit_cost' => 'float',
        'order_item_id' => 'int',
        'return_request_id' => 'int',
        'performed_by' => 'int'
    ];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function return_request()
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function performed_by()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function order_item()
    {
        return $this->belongsTo(OrderItem::class);
    }
}
