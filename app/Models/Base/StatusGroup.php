<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Status;
use App\Models\StatusTransition;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class StatusGroup
 * 
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property bool $is_system
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|StatusTransition[] $status_transitions_where_group
 * @property Collection|Status[] $statuses_where_group
 *
 * @package App\Models\Base
 */
class StatusGroup extends Model
{
    protected $table = 'status_groups';

    protected $casts = [
        'is_system' => 'bool',
        'is_active' => 'bool'
    ];

    public function status_transitions_where_group()
    {
        return $this->hasMany(StatusTransition::class, 'group_id');
    }

    public function statuses_where_group()
    {
        return $this->hasMany(Status::class, 'group_id');
    }
}
