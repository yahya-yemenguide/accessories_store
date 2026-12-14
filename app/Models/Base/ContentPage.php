<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Advertisement;
use App\Models\ContentPageBlock;
use App\Models\ContentSection;
use App\Models\NavigationItem;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ContentPage
 * 
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property string $template_key
 * @property int $status_id
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property bool $is_system
 * @property Carbon|null $published_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $deleted_at
 * 
 * @property Status $status
 * @property Collection|Advertisement[] $advertisements_where_target_page
 * @property Collection|ContentPageBlock[] $content_page_blocks_where_page
 * @property Collection|ContentSection[] $content_sections_where_page
 * @property Collection|NavigationItem[] $navigation_items_where_page
 *
 * @package App\Models\Base
 */
class ContentPage extends Model
{
    use SoftDeletes;
    protected $table = 'content_pages';

    protected $casts = [
        'status_id' => 'int',
        'is_system' => 'bool',
        'published_at' => 'datetime',
        'created_by' => 'int',
        'updated_by' => 'int'
    ];

    public function updated_by()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function advertisements_where_target_page()
    {
        return $this->hasMany(Advertisement::class, 'target_page_id');
    }

    public function content_page_blocks_where_page()
    {
        return $this->hasMany(ContentPageBlock::class, 'page_id');
    }

    public function content_sections_where_page()
    {
        return $this->hasMany(ContentSection::class, 'page_id');
    }

    public function navigation_items_where_page()
    {
        return $this->hasMany(NavigationItem::class, 'page_id');
    }
}
