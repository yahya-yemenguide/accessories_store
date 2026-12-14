<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Backup
 * 
 * @property int $id
 * @property string $backup_name
 * @property string $backup_type
 * @property string $storage_disk
 * @property string|null $file_path
 * @property int $file_size
 * @property string|null $checksum
 * @property int $status_id
 * @property int|null $created_by
 * @property Carbon $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $last_restored_at
 * @property string|null $error_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Status $status
 *
 * @package App\Models\Base
 */
class Backup extends Model
{
    protected $table = 'backups';

    protected $casts = [
        'file_size' => 'int',
        'status_id' => 'int',
        'created_by' => 'int',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'last_restored_at' => 'datetime'
    ];

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
