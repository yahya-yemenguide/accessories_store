<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\CustomerAddress;
use App\Models\DeliveryArea;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class DeliveryRegion
 * 
 * @property int $id
 * @property string $name
 * @property string $code
 * @property float $delivery_fee
 * @property int|null $estimated_delivery_hours
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|CustomerAddress[] $customer_addresses_where_region
 * @property Collection|DeliveryArea[] $delivery_areas_where_region
 * @property Collection|Order[] $orders_where_region
 *
 * @package App\Models\Base
 */
class DeliveryRegion extends Model
{
    protected $table = 'delivery_regions';

    protected $casts = [
        'delivery_fee' => 'float',
        'estimated_delivery_hours' => 'int',
        'sort_order' => 'int',
        'is_active' => 'bool'
    ];

    public function customer_addresses_where_region()
    {
        return $this->hasMany(CustomerAddress::class, 'region_id');
    }

    public function delivery_areas_where_region()
    {
        return $this->hasMany(DeliveryArea::class, 'region_id');
    }

    public function orders_where_region()
    {
        return $this->hasMany(Order::class, 'region_id');
    }
}
