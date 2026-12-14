<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Conversation
 * 
 * @property int $id
 * @property int $customer_id
 * @property int|null $order_id
 * @property string|null $subject
 * @property int $status_id
 * @property int|null $assigned_to
 * @property Carbon|null $last_message_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Status $status
 * @property User $customer
 * @property Order|null $order
 * @property Collection|ConversationParticipant[] $conversation_participants
 * @property Collection|Message[] $messages
 * @property Collection|ReturnRequest[] $return_requests
 *
 * @package App\Models\Base
 */
class Conversation extends Model
{
    protected $table = 'conversations';

    protected $casts = [
        'customer_id' => 'int',
        'order_id' => 'int',
        'status_id' => 'int',
        'assigned_to' => 'int',
        'last_message_at' => 'datetime',
        'closed_at' => 'datetime'
    ];

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function assigned_to()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function conversation_participants()
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function return_requests()
    {
        return $this->hasMany(ReturnRequest::class);
    }
}
