<?php
namespace App\Http\Controllers\Front\Marketing;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

final class ContactController extends Controller
{
    // Fail closed even if an outdated route cache still references this action.
    public function send(Request $r)
    {
        abort(410,'تم إيقاف نموذج الرسائل. استخدمي المحادثات.');
    }
}

