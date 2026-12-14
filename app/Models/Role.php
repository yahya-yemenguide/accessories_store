<?php

namespace App\Models;

use App\Models\Base\Role as BaseRole;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Role extends BaseRole
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public function rolePermissionRecords()
    {
        return $this->hasMany(RolePermission::class, 'role_id', 'id');
    }
}
