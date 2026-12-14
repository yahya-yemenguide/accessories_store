<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\ContentPage;
use App\Models\NavigationItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ContentSection
 * 
 * @property int $id
 * @property string $section_key
 * @property int|null $page_id
 * @property string $component_type
 * @property string|null $title
 * @property string|null $subtitle
 * @property string|null $description
 * @property string $content_data
 * @property int $sort_order
 * @property bool $is_visible
 * @property int $schema_version
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property ContentPage|null $page
 * @property Collection|NavigationItem[] $navigation_items_where_section
 *
 * @package App\Models\Base
 */
class ContentSection extends Model
{
    protected $table = 'content_sections';

    protected $casts = [
        'page_id' => 'int',
        'sort_order' => 'int',
        'is_visible' => 'bool',
        'schema_version' => 'int',
        'updated_by' => 'int'
    ];

    public function updated_by()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function page()
    {
        return $this->belongsTo(ContentPage::class, 'page_id');
    }

    public function navigation_items_where_section()
    {
        return $this->hasMany(NavigationItem::class, 'section_id');
    }
}
