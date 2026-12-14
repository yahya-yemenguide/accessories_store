<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Advertisement;
use App\Models\NavigationItem;
use App\Models\OfferCategory;
use App\Models\OfferRedemption;
use App\Models\OrderDiscount;
use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Offer
 * 
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property string $offer_type
 * @property string $discount_type
 * @property float $discount_value
 * @property string|null $coupon_code
 * @property float $minimum_order
 * @property float|null $maximum_discount
 * @property int|null $buy_quantity
 * @property int|null $reward_quantity
 * @property string|null $reward_method
 * @property float|null $reward_value
 * @property float|null $bundle_price
 * @property int|null $usage_limit
 * @property bool $once_per_customer
 * @property int $priority
 * @property bool $is_stackable
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property int $status_id
 * @property bool $is_visible
 * @property string|null $artwork_path
 * @property Carbon|null $ended_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Status $status
 * @property Collection|Advertisement[] $advertisements_where_target_offer
 * @property Collection|NavigationItem[] $navigation_items
 * @property Collection|OfferCategory[] $offer_categories
 * @property Collection|Product[] $products
 * @property Collection|OfferRedemption[] $offer_redemptions
 * @property Collection|OrderDiscount[] $order_discounts
 *
 * @package App\Models\Base
 */
class Offer extends Model
{
    protected $table = 'offers';

    protected $casts = [
        'discount_value' => 'float',
        'minimum_order' => 'float',
        'maximum_discount' => 'float',
        'buy_quantity' => 'int',
        'reward_quantity' => 'int',
        'reward_value' => 'float',
        'bundle_price' => 'float',
        'usage_limit' => 'int',
        'once_per_customer' => 'bool',
        'priority' => 'int',
        'is_stackable' => 'bool',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'status_id' => 'int',
        'is_visible' => 'bool',
        'ended_at' => 'datetime',
        'created_by' => 'int'
    ];

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function advertisements_where_target_offer()
    {
        return $this->hasMany(Advertisement::class, 'target_offer_id');
    }

    public function navigation_items()
    {
        return $this->hasMany(NavigationItem::class);
    }

    public function offer_categories()
    {
        return $this->hasMany(OfferCategory::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'offer_products')
                    ->withPivot('id', 'target_role', 'required_quantity')
                    ->withTimestamps();
    }

    public function offer_redemptions()
    {
        return $this->hasMany(OfferRedemption::class);
    }

    public function order_discounts()
    {
        return $this->hasMany(OrderDiscount::class);
    }
}
