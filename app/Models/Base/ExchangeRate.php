<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ExchangeRate
 * 
 * @property int $id
 * @property string $base_currency
 * @property string $quote_currency
 * @property string $market
 * @property float $rate
 * @property string $source_type
 * @property string|null $source_name
 * @property Carbon $effective_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|Order[] $orders
 *
 * @package App\Models\Base
 */
class ExchangeRate extends Model
{
    protected $table = 'exchange_rates';

    protected $casts = [
        'rate' => 'float',
        'effective_at' => 'datetime',
        'created_by' => 'int'
    ];

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
