<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Cart;
use App\Models\Conversation;
use App\Models\CustomerAddress;
use App\Models\DeliveryArea;
use App\Models\DeliveryRegion;
use App\Models\ExchangeRate;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\OfferRedemption;
use App\Models\OrderDiscount;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Status;
use App\Models\SupportTicket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Order
 * 
 * @property int $id
 * @property string $order_number
 * @property int $user_id
 * @property int|null $source_cart_id
 * @property int $status_id
 * @property int $payment_status_id
 * @property string $payment_method
 * @property string $currency_code
 * @property string $display_currency
 * @property int|null $exchange_rate_id
 * @property float|null $exchange_rate_snapshot
 * @property string|null $exchange_market
 * @property float $subtotal
 * @property float $discount_total
 * @property float $delivery_fee
 * @property float $delivery_discount
 * @property float $grand_total
 * @property string|null $notes
 * @property string|null $cancellation_reason
 * @property string $idempotency_key
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $cancelled_at
 * @property string $delivery_method
 * @property int|null $customer_address_id
 * @property string $recipient_name
 * @property string $recipient_phone
 * @property string|null $recipient_phone_alt
 * @property int|null $region_id
 * @property int|null $area_id
 * @property string|null $address_snapshot
 * @property string $schedule_mode
 * @property Carbon|null $requested_at
 * @property Carbon|null $appointment_confirmed_at
 * @property string|null $pickup_location
 * @property string|null $delivery_notes
 * @property int|null $appointment_confirmed_by
 * @property Carbon|null $dispatched_at
 * @property Carbon|null $received_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Status $payment_status
 * @property Status $status
 * @property ExchangeRate|null $exchange_rate
 * @property DeliveryRegion|null $region
 * @property User $user
 * @property Cart|null $source_cart
 * @property DeliveryArea|null $area
 * @property CustomerAddress|null $customer_address
 * @property Collection|Conversation[] $conversations
 * @property Collection|Invoice[] $invoices
 * @property Collection|Message[] $messages
 * @property Collection|OfferRedemption[] $offer_redemptions
 * @property Collection|OrderDiscount[] $order_discounts
 * @property Collection|OrderItem[] $order_items
 * @property Collection|Status[] $statuses
 * @property Collection|Payment[] $payments
 * @property Collection|Refund[] $refunds
 * @property Collection|SupportTicket[] $support_tickets
 *
 * @package App\Models\Base
 */
class Order extends Model
{
    protected $table = 'orders';

    protected $casts = [
        'user_id' => 'int',
        'source_cart_id' => 'int',
        'status_id' => 'int',
        'payment_status_id' => 'int',
        'exchange_rate_id' => 'int',
        'exchange_rate_snapshot' => 'float',
        'subtotal' => 'float',
        'discount_total' => 'float',
        'delivery_fee' => 'float',
        'delivery_discount' => 'float',
        'grand_total' => 'float',
        'confirmed_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'customer_address_id' => 'int',
        'region_id' => 'int',
        'area_id' => 'int',
        'requested_at' => 'datetime',
        'appointment_confirmed_at' => 'datetime',
        'appointment_confirmed_by' => 'int',
        'dispatched_at' => 'datetime',
        'received_at' => 'datetime'
    ];

    public function payment_status()
    {
        return $this->belongsTo(Status::class, 'payment_status_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function appointment_confirmed_by()
    {
        return $this->belongsTo(User::class, 'appointment_confirmed_by');
    }

    public function exchange_rate()
    {
        return $this->belongsTo(ExchangeRate::class);
    }

    public function region()
    {
        return $this->belongsTo(DeliveryRegion::class, 'region_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function source_cart()
    {
        return $this->belongsTo(Cart::class, 'source_cart_id');
    }

    public function area()
    {
        return $this->belongsTo(DeliveryArea::class, 'area_id');
    }

    public function customer_address()
    {
        return $this->belongsTo(CustomerAddress::class);
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function offer_redemptions()
    {
        return $this->hasMany(OfferRedemption::class);
    }

    public function order_discounts()
    {
        return $this->hasMany(OrderDiscount::class);
    }

    public function order_items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statuses()
    {
        return $this->belongsToMany(Status::class, 'order_status_history', 'order_id', 'to_status_id')
                    ->withPivot('id', 'from_status_id', 'changed_by', 'note');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function support_tickets()
    {
        return $this->hasMany(SupportTicket::class);
    }
}
