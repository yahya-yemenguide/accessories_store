<?php
namespace App\Services\Shared\Auth;

use App\Models\User;
use App\Services\Admin\Auth\AdminAccess;
use App\Services\Front\Auth\CustomerAccess;

/** Shared entry point; delegates all area-specific rules to Admin and Front. */
final class AccountAccess
{
    public function __construct(private AccountStatus $status, private AdminAccess $admin, private CustomerAccess $front) {}
    public function statusId(string $group, string $behavior): ?int { return $this->status->statusId($group,$behavior); }
    public function staff(User $u): bool { return $this->status->staff($u); }
    public function active(User $u): bool { return $this->status->active($u); }
    public function fingerprint(User $u): string { return $this->status->fingerprint($u); }
    public function permissions(User $u): array { return $this->admin->permissions($u); }
    public function section(User $u,string $section): bool { return $this->admin->section($u,$section); }
    public function destination(User $u,?array $intended=null): string
    {
        return $this->staff($u) ? $this->admin->destination($u,$intended) : $this->front->destination($u,$intended);
    }
}
