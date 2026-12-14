<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\CustomerAddress;
use App\Models\DeliveryRegion;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class DeliveryArea
 * 
 * @property int $id
 * @property int $region_id
 * @property string $name
 * @property float|null $delivery_fee
 * @property int|null $estimated_delivery_hours
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property DeliveryRegion $region
 * @property Collection|CustomerAddress[] $customer_addresses_where_area
 * @property Collection|Order[] $orders_where_area
 *
 * @package App\Models\Base
 */
class DeliveryArea extends Model
{
    protected $table = 'delivery_areas';

    protected $casts = [
        'region_id' => 'int',
        'delivery_fee' => 'float',
        'estimated_delivery_hours' => 'int',
        'sort_order' => 'int',
        'is_active' => 'bool'
    ];

    public function region()
    {
        return $this->belongsTo(DeliveryRegion::class, 'region_id');
    }

    public function customer_addresses_where_area()
    {
        return $this->hasMany(CustomerAddress::class, 'area_id');
    }

    public function orders_where_area()
    {
        return $this->hasMany(Order::class, 'area_id');
    }
}
