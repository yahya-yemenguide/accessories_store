<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReviewLike;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Review
 * 
 * @property int $id
 * @property int $user_id
 * @property int|null $product_id
 * @property int|null $order_item_id
 * @property int|null $parent_id
 * @property string $review_type
 * @property int|null $rating
 * @property string $body
 * @property string|null $image_path
 * @property int $status_id
 * @property bool $is_pinned
 * @property int|null $moderated_by
 * @property Carbon|null $moderated_at
 * @property string|null $moderation_reason
 * @property Carbon|null $edited_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property \App\Models\Review|null $parent
 * @property User $user
 * @property Status $status
 * @property OrderItem|null $order_item
 * @property Product|null $product
 * @property Collection|ReviewLike[] $review_likes
 * @property Collection|\App\Models\Review[] $reviews_where_parent
 *
 * @package App\Models\Base
 */
class Review extends Model
{
    protected $table = 'reviews';

    protected $casts = [
        'user_id' => 'int',
        'product_id' => 'int',
        'order_item_id' => 'int',
        'parent_id' => 'int',
        'rating' => 'int',
        'status_id' => 'int',
        'is_pinned' => 'bool',
        'moderated_by' => 'int',
        'moderated_at' => 'datetime',
        'edited_at' => 'datetime'
    ];

    public function parent()
    {
        return $this->belongsTo(\App\Models\Review::class, 'parent_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function moderated_by()
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function order_item()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function review_likes()
    {
        return $this->hasMany(ReviewLike::class);
    }

    public function reviews_where_parent()
    {
        return $this->hasMany(\App\Models\Review::class, 'parent_id');
    }
}
