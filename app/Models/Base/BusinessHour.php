<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class BusinessHour
 * 
 * @property int $id
 * @property int $weekday
 * @property string $service_type
 * @property Carbon $opening_time
 * @property Carbon $closing_time
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models\Base
 */
class BusinessHour extends Model
{
    protected $table = 'business_hours';

    protected $casts = [
        'weekday' => 'int',
        'opening_time' => 'datetime',
        'closing_time' => 'datetime',
        'is_active' => 'bool'
    ];
}
