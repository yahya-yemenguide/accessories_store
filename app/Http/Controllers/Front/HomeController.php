<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Services\Shared\Auth\AccountService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request, AccountService $accounts): View|RedirectResponse
    {
        if (!$request->user()
            && ($request->isSecure() || app()->environment('local','testing'))
            && $accounts->ownerSetupAvailable()) {
            return redirect()->route('auth.setup')
                ->header('Cache-Control', 'private, no-store, max-age=0')
                ->header('X-DK-Private', '1');
        }
        return view('front.home.index');
    }
}
