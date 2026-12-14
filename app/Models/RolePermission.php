<?php

namespace App\Models;

use App\Models\Base\RolePermission as BaseRolePermission;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class RolePermission extends BaseRolePermission
{
    protected $fillable = [];
    protected $guarded = ['*'];

    public function grantedByUser()
    {
        return $this->belongsTo(User::class, 'granted_by', 'id');
    }
}
