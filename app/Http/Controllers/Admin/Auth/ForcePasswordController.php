<?php
namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForcePasswordRequest;
use App\Services\Shared\Auth\FirstPasswordService;

final class ForcePasswordController extends Controller
{
    public function __invoke(ForcePasswordRequest $request, FirstPasswordService $service)
    {
        return $service->change($request,'admin');
    }
}
