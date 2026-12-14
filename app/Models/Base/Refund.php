<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ReturnRequest;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Refund
 * 
 * @property int $id
 * @property int $order_id
 * @property int $payment_id
 * @property int|null $return_request_id
 * @property string $refund_number
 * @property float $amount
 * @property string $currency_code
 * @property int $status_id
 * @property string $refund_method
 * @property string|null $transaction_reference
 * @property string|null $proof_path
 * @property string $reason
 * @property int|null $processed_by
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Payment $payment
 * @property Order $order
 * @property ReturnRequest|null $return_request
 * @property Status $status
 *
 * @package App\Models\Base
 */
class Refund extends Model
{
    protected $table = 'refunds';

    protected $casts = [
        'order_id' => 'int',
        'payment_id' => 'int',
        'return_request_id' => 'int',
        'amount' => 'float',
        'status_id' => 'int',
        'processed_by' => 'int',
        'processed_at' => 'datetime'
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function processed_by()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function return_request()
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }
}
