<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Order;
use App\Models\Status;
use App\Models\SupportTicketReply;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SupportTicket
 * 
 * @property int $id
 * @property string $ticket_number
 * @property int|null $user_id
 * @property int|null $order_id
 * @property string $sender_name
 * @property string|null $sender_phone
 * @property string|null $sender_email
 * @property string $ticket_type
 * @property string $subject
 * @property string $message
 * @property int $status_id
 * @property string $priority
 * @property int|null $assigned_to
 * @property Carbon|null $closed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Order|null $order
 * @property Status $status
 * @property User|null $user
 * @property Collection|SupportTicketReply[] $support_ticket_replies_where_ticket
 *
 * @package App\Models\Base
 */
class SupportTicket extends Model
{
    protected $table = 'support_tickets';

    protected $casts = [
        'user_id' => 'int',
        'order_id' => 'int',
        'status_id' => 'int',
        'assigned_to' => 'int',
        'closed_at' => 'datetime'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function assigned_to()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function support_ticket_replies_where_ticket()
    {
        return $this->hasMany(SupportTicketReply::class, 'ticket_id');
    }
}
