<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Offer;
use App\Models\OfferRedemption;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OrderDiscount
 * 
 * @property int $id
 * @property int $order_id
 * @property int|null $order_item_id
 * @property int|null $offer_id
 * @property int|null $redemption_id
 * @property string $offer_name_snapshot
 * @property string $discount_scope
 * @property string $discount_type
 * @property float $discount_value
 * @property float $discount_amount
 * @property string $rule_snapshot
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Order $order
 * @property OfferRedemption|null $redemption
 * @property OrderItem|null $order_item
 * @property Offer|null $offer
 *
 * @package App\Models\Base
 */
class OrderDiscount extends Model
{
    protected $table = 'order_discounts';

    protected $casts = [
        'order_id' => 'int',
        'order_item_id' => 'int',
        'offer_id' => 'int',
        'redemption_id' => 'int',
        'discount_value' => 'float',
        'discount_amount' => 'float'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function redemption()
    {
        return $this->belongsTo(OfferRedemption::class, 'redemption_id');
    }

    public function order_item()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }
}
