<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ChatTemplate
 * 
 * @property int $id
 * @property string $template_type
 * @property string|null $title
 * @property string|null $trigger_text
 * @property string $response_text
 * @property int $sort_order
 * @property bool $is_active
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 *
 * @package App\Models\Base
 */
class ChatTemplate extends Model
{
    protected $table = 'chat_templates';

    protected $casts = [
        'sort_order' => 'int',
        'is_active' => 'bool',
        'created_by' => 'int'
    ];

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
