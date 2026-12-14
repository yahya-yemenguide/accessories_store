<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Message;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class MessageUserState
 * 
 * @property int $id
 * @property int $message_id
 * @property int $user_id
 * @property Carbon $hidden_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User $user
 * @property Message $message
 *
 * @package App\Models\Base
 */
class MessageUserState extends Model
{
    protected $table = 'message_user_states';

    protected $casts = [
        'message_id' => 'int',
        'user_id' => 'int',
        'hidden_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function message()
    {
        return $this->belongsTo(Message::class);
    }
}
