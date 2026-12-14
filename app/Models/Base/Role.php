<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Permission;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Role
 * 
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property int $status_id
 * @property bool $is_system
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Status $status
 * @property Collection|Permission[] $permissions
 * @property Collection|User[] $users
 *
 * @package App\Models\Base
 */
class Role extends Model
{
    protected $table = 'roles';

    protected $casts = [
        'status_id' => 'int',
        'is_system' => 'bool'
    ];

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permissions')
                    ->withPivot('id', 'granted_by')
                    ->withTimestamps();
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
