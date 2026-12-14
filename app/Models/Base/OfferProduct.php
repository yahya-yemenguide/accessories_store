<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Offer;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class OfferProduct
 * 
 * @property int $id
 * @property int $offer_id
 * @property int $product_id
 * @property string $target_role
 * @property int|null $required_quantity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Offer $offer
 * @property Product $product
 *
 * @package App\Models\Base
 */
class OfferProduct extends Model
{
    protected $table = 'offer_products';

    protected $casts = [
        'offer_id' => 'int',
        'product_id' => 'int',
        'required_quantity' => 'int'
    ];

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
