<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Order;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Status;
use App\Models\User;
use App\Models\WalletAccount;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Payment
 * 
 * @property int $id
 * @property int $order_id
 * @property int|null $return_request_id
 * @property int $attempt_number
 * @property int|null $wallet_account_id
 * @property string $method
 * @property int $status_id
 * @property float $amount
 * @property string $currency_code
 * @property float|null $exchange_rate_snapshot
 * @property string|null $transfer_reference
 * @property string|null $approved_reference_key
 * @property string|null $proof_path
 * @property string|null $wallet_name_snapshot
 * @property string|null $account_number_snapshot
 * @property Carbon $submitted_at
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $paid_at
 * @property string|null $rejection_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property ReturnRequest|null $return_request
 * @property Status $status
 * @property Order $order
 * @property WalletAccount|null $wallet_account
 * @property Collection|Status[] $statuses
 * @property Collection|Refund[] $refunds
 *
 * @package App\Models\Base
 */
class Payment extends Model
{
    protected $table = 'payments';

    protected $casts = [
        'order_id' => 'int',
        'return_request_id' => 'int',
        'attempt_number' => 'int',
        'wallet_account_id' => 'int',
        'status_id' => 'int',
        'amount' => 'float',
        'exchange_rate_snapshot' => 'float',
        'submitted_at' => 'datetime',
        'reviewed_by' => 'int',
        'reviewed_at' => 'datetime',
        'paid_at' => 'datetime'
    ];

    public function return_request()
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function reviewed_by()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function wallet_account()
    {
        return $this->belongsTo(WalletAccount::class);
    }

    public function statuses()
    {
        return $this->belongsToMany(Status::class, 'payment_status_history', 'payment_id', 'to_status_id')
                    ->withPivot('id', 'from_status_id', 'changed_by', 'note');
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }
}
