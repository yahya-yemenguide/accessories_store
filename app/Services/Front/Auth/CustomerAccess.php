<?php
namespace App\Services\Front\Auth;

use App\Models\User;
use App\Services\Shared\Auth\AccountStatus;

final class CustomerAccess
{
    public function __construct(private AccountStatus $status) {}

    public function allowed(User $user): bool
    {
        return $user->account_type === 'customer' && $this->status->active($user) && !$user->must_change_password;
    }

    public function destination(User $user, ?array $intended = null): string
    {
        abort_unless($this->allowed($user),403);
        if (($intended['area']??null)==='customer') {
            $s=$intended['section']??'profile';
            if ($s==='notifications') return route('front.notifications');
            if ($s==='checkout') return route('front.checkout');
            if ($s==='success') return route('front.order.success');
            if (in_array($s,['profile','orders','favorites','chat','settings'],true)) return route('front.customer.panel',['section'=>$s]);
        }
        return route('front.customer.panel',['section'=>'profile']);
    }
}
