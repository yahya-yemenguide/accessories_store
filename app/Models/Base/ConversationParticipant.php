<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ConversationParticipant
 * 
 * @property int $id
 * @property int $conversation_id
 * @property int $user_id
 * @property int|null $last_read_message_id
 * @property Carbon|null $last_read_at
 * @property bool $is_pinned
 * @property bool $is_archived
 * @property Carbon $joined_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Conversation $conversation
 * @property User $user
 * @property Message|null $last_read_message
 *
 * @package App\Models\Base
 */
class ConversationParticipant extends Model
{
    protected $table = 'conversation_participants';

    protected $casts = [
        'conversation_id' => 'int',
        'user_id' => 'int',
        'last_read_message_id' => 'int',
        'last_read_at' => 'datetime',
        'is_pinned' => 'bool',
        'is_archived' => 'bool',
        'joined_at' => 'datetime'
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function last_read_message()
    {
        return $this->belongsTo(Message::class, 'last_read_message_id');
    }
}
