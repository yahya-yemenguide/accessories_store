<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\SupportTicket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class SupportTicketReply
 * 
 * @property int $id
 * @property int $ticket_id
 * @property int|null $sender_id
 * @property string $reply_text
 * @property string|null $attachment_path
 * @property bool $is_internal_note
 * @property Carbon $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User|null $sender
 * @property SupportTicket $ticket
 *
 * @package App\Models\Base
 */
class SupportTicketReply extends Model
{
    protected $table = 'support_ticket_replies';

    protected $casts = [
        'ticket_id' => 'int',
        'sender_id' => 'int',
        'is_internal_note' => 'bool',
        'sent_at' => 'datetime'
    ];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function ticket()
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }
}
