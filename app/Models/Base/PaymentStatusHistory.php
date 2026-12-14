<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Payment;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class PaymentStatusHistory
 * 
 * @property int $id
 * @property int $payment_id
 * @property int|null $from_status_id
 * @property int $to_status_id
 * @property int|null $changed_by
 * @property string|null $note
 * @property Carbon $created_at
 * 
 * @property Status|null $from_status
 * @property Payment $payment
 * @property Status $to_status
 *
 * @package App\Models\Base
 */
class PaymentStatusHistory extends Model
{
    protected $table = 'payment_status_history';
    public $timestamps = false;

    protected $casts = [
        'payment_id' => 'int',
        'from_status_id' => 'int',
        'to_status_id' => 'int',
        'changed_by' => 'int'
    ];

    public function from_status()
    {
        return $this->belongsTo(Status::class, 'from_status_id');
    }

    public function changed_by()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function to_status()
    {
        return $this->belongsTo(Status::class, 'to_status_id');
    }
}
