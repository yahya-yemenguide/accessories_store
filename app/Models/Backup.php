<?php

namespace App\Models;

use App\Models\Base\Backup as BaseBackup;

class Backup extends BaseBackup
{
	protected $fillable = [
		'backup_name',
		'backup_type',
		'storage_disk',
		'file_path',
		'file_size',
		'checksum',
		'status_id',
		'created_by',
		'started_at',
		'completed_at',
		'last_restored_at',
		'error_message'
	];
}
