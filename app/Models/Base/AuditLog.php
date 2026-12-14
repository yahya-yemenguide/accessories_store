<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class AuditLog
 * 
 * @property int $id
 * @property int|null $actor_id
 * @property string $action_code
 * @property string $entity_type
 * @property int|null $entity_id
 * @property string|null $old_values
 * @property string|null $new_values
 * @property string $description
 * @property string $result
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $request_id
 * @property Carbon $created_at
 * 
 * @property User|null $actor
 *
 * @package App\Models\Base
 */
class AuditLog extends Model
{
    protected $table = 'audit_logs';
    public $timestamps = false;

    protected $casts = [
        'actor_id' => 'int',
        'entity_id' => 'int'
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
