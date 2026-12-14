<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Cart
 * 
 * @property int $id
 * @property int|null $user_id
 * @property string|null $guest_token_hash
 * @property int $status_id
 * @property Carbon $last_activity_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User|null $user
 * @property Status $status
 * @property Collection|CartItem[] $cart_items
 * @property Collection|Order[] $orders_where_source_cart
 *
 * @package App\Models\Base
 */
class Cart extends Model
{
    protected $table = 'carts';

    protected $casts = [
        'user_id' => 'int',
        'status_id' => 'int',
        'last_activity_at' => 'datetime',
        'expires_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function cart_items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders_where_source_cart()
    {
        return $this->hasMany(Order::class, 'source_cart_id');
    }
}
