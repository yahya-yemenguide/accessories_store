<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\Status;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class InventoryReservation
 * 
 * @property int $id
 * @property int $variant_id
 * @property int|null $order_item_id
 * @property int|null $return_request_id
 * @property int $quantity
 * @property int $status_id
 * @property Carbon $reserved_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $released_at
 * @property Carbon|null $consumed_at
 * @property string|null $release_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property ProductVariant $variant
 * @property Status $status
 * @property ReturnRequest|null $return_request
 * @property OrderItem|null $order_item
 *
 * @package App\Models\Base
 */
class InventoryReservation extends Model
{
    protected $table = 'inventory_reservations';

    protected $casts = [
        'variant_id' => 'int',
        'order_item_id' => 'int',
        'return_request_id' => 'int',
        'quantity' => 'int',
        'status_id' => 'int',
        'reserved_at' => 'datetime',
        'expires_at' => 'datetime',
        'released_at' => 'datetime',
        'consumed_at' => 'datetime'
    ];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function return_request()
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function order_item()
    {
        return $this->belongsTo(OrderItem::class);
    }
}
