<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\OrderDiscount;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OrderItem
 * 
 * @property int $id
 * @property int $order_id
 * @property int $variant_id
 * @property string $product_name
 * @property string $sku_snapshot
 * @property string $color_name
 * @property string $size_name
 * @property string|null $image_path_snapshot
 * @property int $quantity
 * @property float $unit_cost
 * @property float $unit_price
 * @property float $discount_amount
 * @property float $line_total
 * @property bool $is_gift
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property ProductVariant $variant
 * @property Order $order
 * @property Collection|InventoryMovement[] $inventory_movements
 * @property Collection|InventoryReservation[] $inventory_reservations
 * @property Collection|OrderDiscount[] $order_discounts
 * @property Collection|ReturnRequest[] $return_requests
 * @property Collection|Review[] $reviews
 *
 * @package App\Models\Base
 */
class OrderItem extends Model
{
    protected $table = 'order_items';

    protected $casts = [
        'order_id' => 'int',
        'variant_id' => 'int',
        'quantity' => 'int',
        'unit_cost' => 'float',
        'unit_price' => 'float',
        'discount_amount' => 'float',
        'line_total' => 'float',
        'is_gift' => 'bool'
    ];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function inventory_movements()
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function inventory_reservations()
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function order_discounts()
    {
        return $this->hasMany(OrderDiscount::class);
    }

    public function return_requests()
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}
