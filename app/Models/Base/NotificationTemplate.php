<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class NotificationTemplate
 * 
 * @property int $id
 * @property string $name
 * @property string $event_code
 * @property string $channel
 * @property string $recipient_type
 * @property string $title_template
 * @property string $body_template
 * @property string $available_variables
 * @property string|null $icon
 * @property string|null $color
 * @property string|null $action_route_key
 * @property bool $is_active
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 *
 * @package App\Models\Base
 */
class NotificationTemplate extends Model
{
    protected $table = 'notification_templates';

    protected $casts = [
        'is_active' => 'bool',
        'updated_by' => 'int'
    ];

    public function updated_by()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
