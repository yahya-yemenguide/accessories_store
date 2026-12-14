<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Conversation;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\Invoice;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ReturnStatusHistory;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ReturnRequest
 * 
 * @property int $id
 * @property string $return_number
 * @property int $order_item_id
 * @property int $requested_by
 * @property int|null $conversation_id
 * @property string $type
 * @property int $status_id
 * @property int $quantity
 * @property string $reason
 * @property int|null $replacement_variant_id
 * @property int|null $replacement_quantity
 * @property string|null $replacement_name_snapshot
 * @property float|null $replacement_unit_price
 * @property float|null $replacement_unit_cost
 * @property float $original_value
 * @property float $price_difference
 * @property string|null $condition
 * @property int $restocked_quantity
 * @property string|null $admin_note
 * @property int|null $processed_by
 * @property Carbon|null $received_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Conversation|null $conversation
 * @property OrderItem $order_item
 * @property Status $status
 * @property ProductVariant|null $replacement_variant
 * @property Collection|InventoryMovement[] $inventory_movements
 * @property Collection|InventoryReservation[] $inventory_reservations
 * @property Collection|Invoice[] $invoices
 * @property Collection|Payment[] $payments
 * @property Collection|Refund[] $refunds
 * @property Collection|ReturnStatusHistory[] $return_status_histories
 *
 * @package App\Models\Base
 */
class ReturnRequest extends Model
{
    protected $table = 'return_requests';

    protected $casts = [
        'order_item_id' => 'int',
        'requested_by' => 'int',
        'conversation_id' => 'int',
        'status_id' => 'int',
        'quantity' => 'int',
        'replacement_variant_id' => 'int',
        'replacement_quantity' => 'int',
        'replacement_unit_price' => 'float',
        'replacement_unit_cost' => 'float',
        'original_value' => 'float',
        'price_difference' => 'float',
        'restocked_quantity' => 'int',
        'processed_by' => 'int',
        'received_at' => 'datetime',
        'completed_at' => 'datetime'
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function requested_by()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function order_item()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function processed_by()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function replacement_variant()
    {
        return $this->belongsTo(ProductVariant::class, 'replacement_variant_id');
    }

    public function inventory_movements()
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function inventory_reservations()
    {
        return $this->hasMany(InventoryReservation::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function return_status_histories()
    {
        return $this->hasMany(ReturnStatusHistory::class);
    }
}
