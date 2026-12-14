<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Cart;
use App\Models\ProductVariant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class CartItem
 * 
 * @property int $id
 * @property int $cart_id
 * @property int $variant_id
 * @property int $quantity
 * @property bool $is_selected
 * @property Carbon $added_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property ProductVariant $variant
 * @property Cart $cart
 *
 * @package App\Models\Base
 */
class CartItem extends Model
{
    protected $table = 'cart_items';

    protected $casts = [
        'cart_id' => 'int',
        'variant_id' => 'int',
        'quantity' => 'int',
        'is_selected' => 'bool',
        'added_at' => 'datetime'
    ];

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }
}
