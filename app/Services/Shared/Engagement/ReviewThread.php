<?php

namespace App\Services\Shared\Engagement;

use App\Services\Shared\Sales\SalesRules;
use Illuminate\Support\Facades\DB;

final class ReviewThread
{
    public const MAX_DEPTH = 4;

    public function __construct(private SalesRules $rules) {}

    public function publicDepth(object $row): ?int
    {
        $product = $row->product_id;
        $published = $this->rules->id('reviews', 'published');
        $depth = 0;
        $seen = [];
        while (true) {
            if ($row->status_id != $published || $row->product_id != $product || isset($seen[$row->id])) return null;
            $seen[$row->id] = true;
            if (!$row->parent_id) {
                if ($product !== null && ($row->review_type !== 'product' || (int) $row->rating < 1 || (int) $row->rating > 5)) return null;
                if ($product === null && $row->review_type !== 'store') return null;
                return $depth;
            }
            if ($row->review_type !== 'reply' || ++$depth > self::MAX_DEPTH) return null;
            $row = DB::table('reviews')->where('id', $row->parent_id)->first();
            if (!$row) return null;
        }
    }

    public function assertReplyable(object $row): void
    {
        $depth = $this->publicDepth($row);
        abort_if($depth === null, 422, 'انشري المشاركة والردود السابقة أولًا قبل إضافة رد جديد.');
        abort_if($depth >= self::MAX_DEPTH, 422, 'بلغت المحادثة أقصى عمق للردود.');
    }
}
