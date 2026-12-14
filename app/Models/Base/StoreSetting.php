<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class StoreSetting
 * 
 * @property int $id
 * @property string $setting_group
 * @property string $setting_key
 * @property string $setting_value
 * @property string $value_type
 * @property string $label
 * @property string|null $description
 * @property bool $is_public
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 *
 * @package App\Models\Base
 */
class StoreSetting extends Model
{
    protected $table = 'store_settings';

    protected $casts = [
        'is_public' => 'bool',
        'updated_by' => 'int'
    ];

    public function updated_by()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
