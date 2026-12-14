<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Permission;
use App\Models\Status;
use App\Models\StatusGroup;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class StatusTransition
 * 
 * @property int $id
 * @property int $group_id
 * @property int $from_status_id
 * @property int $to_status_id
 * @property int|null $permission_id
 * @property string $action_key
 * @property string|null $condition_rules
 * @property string $button_label
 * @property bool $requires_note
 * @property bool $requires_confirmation
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Status $to_status
 * @property Status $from_status
 * @property StatusGroup $group
 * @property Permission|null $permission
 *
 * @package App\Models\Base
 */
class StatusTransition extends Model
{
    protected $table = 'status_transitions';

    protected $casts = [
        'group_id' => 'int',
        'from_status_id' => 'int',
        'to_status_id' => 'int',
        'permission_id' => 'int',
        'requires_note' => 'bool',
        'requires_confirmation' => 'bool',
        'is_active' => 'bool',
        'sort_order' => 'int'
    ];

    public function to_status()
    {
        return $this->belongsTo(Status::class, 'to_status_id');
    }

    public function from_status()
    {
        return $this->belongsTo(Status::class, 'from_status_id');
    }

    public function group()
    {
        return $this->belongsTo(StatusGroup::class, 'group_id');
    }

    public function permission()
    {
        return $this->belongsTo(Permission::class);
    }
}
