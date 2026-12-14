<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Order;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OrderStatusHistory
 * 
 * @property int $id
 * @property int $order_id
 * @property int|null $from_status_id
 * @property int $to_status_id
 * @property int|null $changed_by
 * @property string|null $note
 * @property Carbon $created_at
 * 
 * @property Order $order
 * @property Status|null $from_status
 * @property Status $to_status
 *
 * @package App\Models\Base
 */
class OrderStatusHistory extends Model
{
    protected $table = 'order_status_history';
    public $timestamps = false;

    protected $casts = [
        'order_id' => 'int',
        'from_status_id' => 'int',
        'to_status_id' => 'int',
        'changed_by' => 'int'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function changed_by()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function from_status()
    {
        return $this->belongsTo(Status::class, 'from_status_id');
    }

    public function to_status()
    {
        return $this->belongsTo(Status::class, 'to_status_id');
    }
}
