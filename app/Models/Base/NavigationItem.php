<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Category;
use App\Models\ContentPage;
use App\Models\ContentSection;
use App\Models\NavigationMenu;
use App\Models\Offer;
use App\Models\Permission;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class NavigationItem
 * 
 * @property int $id
 * @property int $menu_id
 * @property int|null $parent_id
 * @property string $label
 * @property string|null $icon
 * @property string $target_type
 * @property string|null $route_key
 * @property int|null $page_id
 * @property int|null $category_id
 * @property int|null $product_id
 * @property int|null $offer_id
 * @property int|null $section_id
 * @property string|null $external_url
 * @property int|null $permission_id
 * @property int $sort_order
 * @property bool $open_in_new_tab
 * @property bool $is_visible
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property NavigationMenu $menu
 * @property \App\Models\NavigationItem|null $parent
 * @property ContentPage|null $page
 * @property ContentSection|null $section
 * @property Category|null $category
 * @property Product|null $product
 * @property Permission|null $permission
 * @property Offer|null $offer
 * @property Collection|\App\Models\NavigationItem[] $navigation_items_where_parent
 *
 * @package App\Models\Base
 */
class NavigationItem extends Model
{
    protected $table = 'navigation_items';

    protected $casts = [
        'menu_id' => 'int',
        'parent_id' => 'int',
        'page_id' => 'int',
        'category_id' => 'int',
        'product_id' => 'int',
        'offer_id' => 'int',
        'section_id' => 'int',
        'permission_id' => 'int',
        'sort_order' => 'int',
        'open_in_new_tab' => 'bool',
        'is_visible' => 'bool'
    ];

    public function menu()
    {
        return $this->belongsTo(NavigationMenu::class, 'menu_id');
    }

    public function parent()
    {
        return $this->belongsTo(\App\Models\NavigationItem::class, 'parent_id');
    }

    public function page()
    {
        return $this->belongsTo(ContentPage::class, 'page_id');
    }

    public function section()
    {
        return $this->belongsTo(ContentSection::class, 'section_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function permission()
    {
        return $this->belongsTo(Permission::class);
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }

    public function navigation_items_where_parent()
    {
        return $this->hasMany(\App\Models\NavigationItem::class, 'parent_id');
    }
}
