<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification;

/**
 * Use Laravel's native UUID, array data cast and morphTo notifiable relation.
 * Notification sending uses Laravel's Notifiable trait and database channel.
 */
class Notification extends DatabaseNotification
{
    protected $fillable = [];
    protected $guarded = ['*'];
}
