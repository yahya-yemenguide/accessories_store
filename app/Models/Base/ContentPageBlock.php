<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\ContentPage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ContentPageBlock
 * 
 * @property int $id
 * @property int $page_id
 * @property int|null $parent_id
 * @property string $block_type
 * @property string|null $title
 * @property string $block_data
 * @property int $sort_order
 * @property bool $is_visible
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property ContentPage $page
 * @property \App\Models\ContentPageBlock|null $parent
 * @property Collection|\App\Models\ContentPageBlock[] $content_page_blocks_where_parent
 *
 * @package App\Models\Base
 */
class ContentPageBlock extends Model
{
    protected $table = 'content_page_blocks';

    protected $casts = [
        'page_id' => 'int',
        'parent_id' => 'int',
        'sort_order' => 'int',
        'is_visible' => 'bool'
    ];

    public function page()
    {
        return $this->belongsTo(ContentPage::class, 'page_id');
    }

    public function parent()
    {
        return $this->belongsTo(\App\Models\ContentPageBlock::class, 'parent_id');
    }

    public function content_page_blocks_where_parent()
    {
        return $this->hasMany(\App\Models\ContentPageBlock::class, 'parent_id');
    }
}
