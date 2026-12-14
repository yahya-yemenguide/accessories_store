<?php

namespace App\Models;

use App\Models\Base\SupportTicketReply as BaseSupportTicketReply;

/**
 * Application model. Keep custom rules here; Reliese regenerates Base only.
 * Assign trusted fields explicitly in application services, never raw request data.
 */
class SupportTicketReply extends BaseSupportTicketReply
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
