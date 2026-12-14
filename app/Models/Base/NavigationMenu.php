<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\NavigationItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class NavigationMenu
 * 
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string $location
 * @property string $audience
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|NavigationItem[] $navigation_items_where_menu
 *
 * @package App\Models\Base
 */
class NavigationMenu extends Model
{
    protected $table = 'navigation_menus';

    protected $casts = [
        'is_active' => 'bool'
    ];

    public function navigation_items_where_menu()
    {
        return $this->hasMany(NavigationItem::class, 'menu_id');
    }
}
