<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\NavigationItem;
use App\Models\Role;
use App\Models\StatusTransition;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Permission
 * 
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string $module
 * @property string|null $description
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|NavigationItem[] $navigation_items
 * @property Collection|Role[] $roles
 * @property Collection|StatusTransition[] $status_transitions
 *
 * @package App\Models\Base
 */
class Permission extends Model
{
    protected $table = 'permissions';

    protected $casts = [
        'is_active' => 'bool'
    ];

    public function navigation_items()
    {
        return $this->hasMany(NavigationItem::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permissions')
                    ->withPivot('id', 'granted_by')
                    ->withTimestamps();
    }

    public function status_transitions()
    {
        return $this->hasMany(StatusTransition::class);
    }
}
