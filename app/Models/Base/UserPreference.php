<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class UserPreference
 * 
 * @property int $id
 * @property int $user_id
 * @property string $theme
 * @property string $language
 * @property string $currency_code
 * @property string $exchange_market
 * @property string $digits_format
 * @property string|null $notification_preferences
 * @property string|null $interface_preferences
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User $user
 *
 * @package App\Models\Base
 */
class UserPreference extends Model
{
    protected $table = 'user_preferences';

    protected $casts = [
        'user_id' => 'int'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
