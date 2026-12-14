<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class RolePermission
 * 
 * @property int $id
 * @property int $role_id
 * @property int $permission_id
 * @property int|null $granted_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Role $role
 * @property Permission $permission
 *
 * @package App\Models\Base
 */
class RolePermission extends Model
{
    protected $table = 'role_permissions';

    protected $casts = [
        'role_id' => 'int',
        'permission_id' => 'int',
        'granted_by' => 'int'
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function granted_by()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function permission()
    {
        return $this->belongsTo(Permission::class);
    }
}
