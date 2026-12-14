<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\ProductVariant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Color
 * 
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $hex_code
 * @property int $sort_order
 * @property bool $is_active
 * @property bool $is_system
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|ProductVariant[] $product_variants
 *
 * @package App\Models\Base
 */
class Color extends Model
{
    protected $table = 'colors';

    protected $casts = [
        'sort_order' => 'int',
        'is_active' => 'bool',
        'is_system' => 'bool'
    ];

    public function product_variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
}
