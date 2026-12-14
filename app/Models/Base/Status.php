<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Advertisement;
use App\Models\Backup;
use App\Models\Cart;
use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Conversation;
use App\Models\InventoryReservation;
use App\Models\Offer;
use App\Models\OfferRedemption;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\ReturnStatusHistory;
use App\Models\Review;
use App\Models\Role;
use App\Models\StatusGroup;
use App\Models\StatusTransition;
use App\Models\SupportTicket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Status
 * 
 * @property int $id
 * @property int $group_id
 * @property string $name
 * @property string $code
 * @property string $behavior_key
 * @property string $color
 * @property string $icon
 * @property string|null $description
 * @property string|null $customer_message
 * @property int $sort_order
 * @property bool $is_initial
 * @property bool $is_final
 * @property bool $is_system
 * @property bool $is_visible_to_customer
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property StatusGroup $group
 * @property Collection|Advertisement[] $advertisements
 * @property Collection|Backup[] $backups
 * @property Collection|Cart[] $carts
 * @property Collection|Category[] $categories
 * @property Collection|ContentPage[] $content_pages
 * @property Collection|Conversation[] $conversations
 * @property Collection|InventoryReservation[] $inventory_reservations
 * @property Collection|OfferRedemption[] $offer_redemptions
 * @property Collection|Offer[] $offers
 * @property Collection|Order[] $orders
 * @property Collection|Order[] $orders_where_payment_status
 * @property Collection|Payment[] $payments
 * @property Collection|Product[] $products
 * @property Collection|Refund[] $refunds
 * @property Collection|ReturnRequest[] $return_requests
 * @property Collection|ReturnStatusHistory[] $return_status_histories_where_from_status
 * @property Collection|ReturnStatusHistory[] $return_status_histories_where_to_status
 * @property Collection|Review[] $reviews
 * @property Collection|Role[] $roles
 * @property Collection|StatusTransition[] $status_transitions_where_to_status
 * @property Collection|StatusTransition[] $status_transitions_where_from_status
 * @property Collection|SupportTicket[] $support_tickets
 * @property Collection|User[] $users
 *
 * @package App\Models\Base
 */
class Status extends Model
{
    protected $table = 'statuses';

    protected $casts = [
        'group_id' => 'int',
        'sort_order' => 'int',
        'is_initial' => 'bool',
        'is_final' => 'bool',
        'is_system' => 'bool',
        'is_visible_to_customer' => 'bool',
        'is_active' => 'bool'
    ];

    public function group()
    {
        return $this->belongsTo(StatusGroup::class, 'group_id');
    }

    public function advertisements()
    {
        return $this->hasMany(Advertisement::class);
    }

    public function backups()
    {
        return $this->hasMany(Backup::class);
    }

    public function carts()
    {
        return $this->hasMany(Cart::class);
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function content_pages()
    {
        return $this->hasMany(ContentPage::class);
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    public function inventory_reservations()
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function offer_redemptions()
    {
        return $this->hasMany(OfferRedemption::class);
    }

    public function offers()
    {
        return $this->hasMany(Offer::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function orders_where_payment_status()
    {
        return $this->hasMany(Order::class, 'payment_status_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function return_requests()
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function return_status_histories_where_from_status()
    {
        return $this->hasMany(ReturnStatusHistory::class, 'from_status_id');
    }

    public function return_status_histories_where_to_status()
    {
        return $this->hasMany(ReturnStatusHistory::class, 'to_status_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function roles()
    {
        return $this->hasMany(Role::class);
    }

    public function status_transitions_where_to_status()
    {
        return $this->hasMany(StatusTransition::class, 'to_status_id');
    }

    public function status_transitions_where_from_status()
    {
        return $this->hasMany(StatusTransition::class, 'from_status_id');
    }

    public function support_tickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
