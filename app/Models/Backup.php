<?php

namespace App\Models;

use App\Models\Base\Backup as BaseBackup;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class Backup extends BaseBackup
{
    protected $fillable = [];
    protected $guarded = ['*'];

    protected $hidden = [
        'checksum',
        'error_message',
        'file_path',
    ];

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
