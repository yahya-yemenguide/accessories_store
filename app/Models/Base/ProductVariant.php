<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\CartItem;
use App\Models\Color;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ReturnRequest;
use App\Models\Size;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ProductVariant
 * 
 * @property int $id
 * @property int $product_id
 * @property int $color_id
 * @property int $size_id
 * @property string $sku
 * @property int $stock_quantity
 * @property float|null $cost_price
 * @property float|null $selling_price
 * @property int|null $low_stock_threshold
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $deleted_at
 * 
 * @property Product $product
 * @property Size $size
 * @property Color $color
 * @property Collection|CartItem[] $cart_items_where_variant
 * @property Collection|InventoryMovement[] $inventory_movements_where_variant
 * @property Collection|InventoryReservation[] $inventory_reservations_where_variant
 * @property Collection|OrderItem[] $order_items_where_variant
 * @property Collection|ProductImage[] $product_images_where_variant
 * @property Collection|ReturnRequest[] $return_requests_where_replacement_variant
 *
 * @package App\Models\Base
 */
class ProductVariant extends Model
{
    use SoftDeletes;
    protected $table = 'product_variants';

    protected $casts = [
        'product_id' => 'int',
        'color_id' => 'int',
        'size_id' => 'int',
        'stock_quantity' => 'int',
        'cost_price' => 'float',
        'selling_price' => 'float',
        'low_stock_threshold' => 'int',
        'is_active' => 'bool'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function size()
    {
        return $this->belongsTo(Size::class);
    }

    public function color()
    {
        return $this->belongsTo(Color::class);
    }

    public function cart_items_where_variant()
    {
        return $this->hasMany(CartItem::class, 'variant_id');
    }

    public function inventory_movements_where_variant()
    {
        return $this->hasMany(InventoryMovement::class, 'variant_id');
    }

    public function inventory_reservations_where_variant()
    {
        return $this->hasMany(InventoryReservation::class, 'variant_id');
    }

    public function order_items_where_variant()
    {
        return $this->hasMany(OrderItem::class, 'variant_id');
    }

    public function product_images_where_variant()
    {
        return $this->hasMany(ProductImage::class, 'variant_id');
    }

    public function return_requests_where_replacement_variant()
    {
        return $this->hasMany(ReturnRequest::class, 'replacement_variant_id');
    }
}
