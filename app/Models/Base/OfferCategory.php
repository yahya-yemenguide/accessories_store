<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Category;
use App\Models\Offer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OfferCategory
 * 
 * @property int $id
 * @property int $offer_id
 * @property int $category_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Category $category
 * @property Offer $offer
 *
 * @package App\Models\Base
 */
class OfferCategory extends Model
{
    protected $table = 'offer_categories';

    protected $casts = [
        'offer_id' => 'int',
        'category_id' => 'int'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }
}
