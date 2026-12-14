<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class VerificationCode
 * 
 * @property int $id
 * @property int $user_id
 * @property string $purpose
 * @property string $destination
 * @property string $code_hash
 * @property int $attempts
 * @property int $max_attempts
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property User $user
 *
 * @package App\Models\Base
 */
class VerificationCode extends Model
{
    protected $table = 'verification_codes';

    protected $casts = [
        'user_id' => 'int',
        'attempts' => 'int',
        'max_attempts' => 'int',
        'expires_at' => 'datetime',
        'consumed_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
