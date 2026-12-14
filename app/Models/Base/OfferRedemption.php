<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Offer;
use App\Models\Order;
use App\Models\OrderDiscount;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OfferRedemption
 * 
 * @property int $id
 * @property int $offer_id
 * @property int $user_id
 * @property int $order_id
 * @property string|null $coupon_code_snapshot
 * @property int $status_id
 * @property Carbon $redeemed_at
 * @property Carbon|null $released_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User $user
 * @property Offer $offer
 * @property Order $order
 * @property Status $status
 * @property Collection|OrderDiscount[] $order_discounts_where_redemption
 *
 * @package App\Models\Base
 */
class OfferRedemption extends Model
{
    protected $table = 'offer_redemptions';

    protected $casts = [
        'offer_id' => 'int',
        'user_id' => 'int',
        'order_id' => 'int',
        'status_id' => 'int',
        'redeemed_at' => 'datetime',
        'released_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function order_discounts_where_redemption()
    {
        return $this->hasMany(OrderDiscount::class, 'redemption_id');
    }
}
