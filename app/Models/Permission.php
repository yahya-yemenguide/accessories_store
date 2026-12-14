<?php

namespace App\Models;

use App\Models\Base\Permission as BasePermission;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Permission extends BasePermission
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public function rolePermissionRecords()
    {
        return $this->hasMany(RolePermission::class, 'permission_id', 'id');
    }
}
