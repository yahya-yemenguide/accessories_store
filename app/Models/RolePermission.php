<?php

namespace App\Models;

use App\Models\Base\RolePermission as BaseRolePermission;

class RolePermission extends BaseRolePermission
{
	protected $fillable = [
		'role_id',
		'permission_id',
		'granted_by'
	];
}
