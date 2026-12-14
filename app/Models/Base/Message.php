<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Message
 * 
 * @property int $id
 * @property int $conversation_id
 * @property int|null $sender_id
 * @property string $sender_type
 * @property int|null $reply_to_id
 * @property int|null $order_id
 * @property string $message_type
 * @property string|null $message_body
 * @property string|null $attachment_path
 * @property string|null $attachment_name
 * @property string|null $attachment_mime
 * @property int|null $attachment_size
 * @property Carbon|null $edited_at
 * @property Carbon|null $deleted_for_everyone_at
 * @property Carbon $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User|null $sender
 * @property \App\Models\Message|null $reply_to
 * @property Order|null $order
 * @property Conversation $conversation
 * @property Collection|ConversationParticipant[] $conversation_participants_where_last_read_message
 * @property Collection|User[] $users
 * @property Collection|\App\Models\Message[] $messages_where_reply_to
 *
 * @package App\Models\Base
 */
class Message extends Model
{
    protected $table = 'messages';

    protected $casts = [
        'conversation_id' => 'int',
        'sender_id' => 'int',
        'reply_to_id' => 'int',
        'order_id' => 'int',
        'attachment_size' => 'int',
        'edited_at' => 'datetime',
        'deleted_for_everyone_at' => 'datetime',
        'sent_at' => 'datetime'
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function reply_to()
    {
        return $this->belongsTo(\App\Models\Message::class, 'reply_to_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function conversation_participants_where_last_read_message()
    {
        return $this->hasMany(ConversationParticipant::class, 'last_read_message_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'message_user_states')
                    ->withPivot('id', 'hidden_at')
                    ->withTimestamps();
    }

    public function messages_where_reply_to()
    {
        return $this->hasMany(\App\Models\Message::class, 'reply_to_id');
    }
}
