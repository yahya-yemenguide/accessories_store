<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\DeliveryArea;
use App\Models\DeliveryRegion;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class CustomerAddress
 * 
 * @property int $id
 * @property int $user_id
 * @property string $label
 * @property string $country
 * @property int $region_id
 * @property int|null $area_id
 * @property string $city
 * @property string $district
 * @property string|null $street
 * @property string|null $landmark
 * @property string|null $building
 * @property string|null $floor
 * @property string|null $apartment
 * @property string|null $notes
 * @property bool $is_default
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property DeliveryArea|null $area
 * @property DeliveryRegion $region
 * @property User $user
 * @property Collection|Order[] $orders
 *
 * @package App\Models\Base
 */
class CustomerAddress extends Model
{
    protected $table = 'customer_addresses';

    protected $casts = [
        'user_id' => 'int',
        'region_id' => 'int',
        'area_id' => 'int',
        'is_default' => 'bool'
    ];

    public function area()
    {
        return $this->belongsTo(DeliveryArea::class, 'area_id');
    }

    public function region()
    {
        return $this->belongsTo(DeliveryRegion::class, 'region_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
