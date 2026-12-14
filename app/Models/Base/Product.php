<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\NavigationItem;
use App\Models\Offer;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Product
 * 
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property string $sku
 * @property string $description
 * @property string|null $material
 * @property string|null $specifications
 * @property float $cost_price
 * @property float $selling_price
 * @property int $low_stock_threshold
 * @property bool $is_featured
 * @property bool $is_visible
 * @property int $status_id
 * @property Carbon|null $published_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $deleted_at
 * 
 * @property Status $status
 * @property Category $category
 * @property Collection|Advertisement[] $advertisements_where_target_product
 * @property Collection|Favorite[] $favorites
 * @property Collection|NavigationItem[] $navigation_items
 * @property Collection|Offer[] $offers
 * @property Collection|ProductImage[] $product_images
 * @property Collection|ProductVariant[] $product_variants
 * @property Collection|Review[] $reviews
 *
 * @package App\Models\Base
 */
class Product extends Model
{
    use SoftDeletes;
    protected $table = 'products';

    protected $casts = [
        'category_id' => 'int',
        'cost_price' => 'float',
        'selling_price' => 'float',
        'low_stock_threshold' => 'int',
        'is_featured' => 'bool',
        'is_visible' => 'bool',
        'status_id' => 'int',
        'published_at' => 'datetime',
        'created_by' => 'int'
    ];

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function advertisements_where_target_product()
    {
        return $this->hasMany(Advertisement::class, 'target_product_id');
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function navigation_items()
    {
        return $this->hasMany(NavigationItem::class);
    }

    public function offers()
    {
        return $this->belongsToMany(Offer::class, 'offer_products')
                    ->withPivot('id', 'target_role', 'required_quantity')
                    ->withTimestamps();
    }

    public function product_images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function product_variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}
