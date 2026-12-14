<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\ReturnRequest;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ReturnStatusHistory
 * 
 * @property int $id
 * @property int $return_request_id
 * @property int|null $from_status_id
 * @property int $to_status_id
 * @property int|null $changed_by
 * @property string|null $note
 * @property Carbon $created_at
 * 
 * @property ReturnRequest $return_request
 * @property Status|null $from_status
 * @property Status $to_status
 *
 * @package App\Models\Base
 */
class ReturnStatusHistory extends Model
{
    protected $table = 'return_status_history';
    public $timestamps = false;

    protected $casts = [
        'return_request_id' => 'int',
        'from_status_id' => 'int',
        'to_status_id' => 'int',
        'changed_by' => 'int'
    ];

    public function return_request()
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function changed_by()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function from_status()
    {
        return $this->belongsTo(Status::class, 'from_status_id');
    }

    public function to_status()
    {
        return $this->belongsTo(Status::class, 'to_status_id');
    }
}
