<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Advertisement
 * 
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string $media_type
 * @property string $media_path
 * @property string|null $thumbnail_path
 * @property string $destination_type
 * @property int|null $target_product_id
 * @property int|null $target_category_id
 * @property int|null $target_offer_id
 * @property int|null $target_page_id
 * @property string|null $button_text
 * @property string $device_type
 * @property int $sort_order
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property int $status_id
 * @property int|null $created_by
 * @property int $impressions
 * @property int $clicks
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Category|null $target_category
 * @property Status $status
 * @property ContentPage|null $target_page
 * @property Offer|null $target_offer
 * @property Product|null $target_product
 *
 * @package App\Models\Base
 */
class Advertisement extends Model
{
    protected $table = 'advertisements';

    protected $casts = [
        'target_product_id' => 'int',
        'target_category_id' => 'int',
        'target_offer_id' => 'int',
        'target_page_id' => 'int',
        'sort_order' => 'int',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'status_id' => 'int',
        'created_by' => 'int',
        'impressions' => 'int',
        'clicks' => 'int'
    ];

    public function target_category()
    {
        return $this->belongsTo(Category::class, 'target_category_id');
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function target_page()
    {
        return $this->belongsTo(ContentPage::class, 'target_page_id');
    }

    public function target_offer()
    {
        return $this->belongsTo(Offer::class, 'target_offer_id');
    }

    public function target_product()
    {
        return $this->belongsTo(Product::class, 'target_product_id');
    }
}
