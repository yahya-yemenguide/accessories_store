<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ReviewLike
 * 
 * @property int $id
 * @property int $review_id
 * @property int $user_id
 * @property Carbon $created_at
 * 
 * @property User $user
 * @property Review $review
 *
 * @package App\Models\Base
 */
class ReviewLike extends Model
{
    protected $table = 'review_likes';
    public $timestamps = false;

    protected $casts = [
        'review_id' => 'int',
        'user_id' => 'int'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function review()
    {
        return $this->belongsTo(Review::class);
    }
}
