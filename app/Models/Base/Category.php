<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Advertisement;
use App\Models\NavigationItem;
use App\Models\OfferCategory;
use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Category
 * 
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $cover_image
 * @property string|null $icon
 * @property int $sort_order
 * @property bool $is_visible
 * @property int $status_id
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $deleted_at
 * 
 * @property \App\Models\Category|null $parent
 * @property Status $status
 * @property Collection|Advertisement[] $advertisements_where_target_category
 * @property Collection|\App\Models\Category[] $categories_where_parent
 * @property Collection|NavigationItem[] $navigation_items
 * @property Collection|OfferCategory[] $offer_categories
 * @property Collection|Product[] $products
 *
 * @package App\Models\Base
 */
class Category extends Model
{
    use SoftDeletes;
    protected $table = 'categories';

    protected $casts = [
        'parent_id' => 'int',
        'sort_order' => 'int',
        'is_visible' => 'bool',
        'status_id' => 'int',
        'created_by' => 'int'
    ];

    public function parent()
    {
        return $this->belongsTo(\App\Models\Category::class, 'parent_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function advertisements_where_target_category()
    {
        return $this->hasMany(Advertisement::class, 'target_category_id');
    }

    public function categories_where_parent()
    {
        return $this->hasMany(\App\Models\Category::class, 'parent_id');
    }

    public function navigation_items()
    {
        return $this->hasMany(NavigationItem::class);
    }

    public function offer_categories()
    {
        return $this->hasMany(OfferCategory::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
