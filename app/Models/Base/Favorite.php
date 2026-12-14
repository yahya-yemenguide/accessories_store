<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Favorite
 * 
 * @property int $id
 * @property int $user_id
 * @property int $product_id
 * @property Carbon $created_at
 * 
 * @property Product $product
 * @property User $user
 *
 * @package App\Models\Base
 */
class Favorite extends Model
{
    protected $table = 'favorites';
    public $timestamps = false;

    protected $casts = [
        'user_id' => 'int',
        'product_id' => 'int'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
