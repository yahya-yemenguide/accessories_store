<?php
namespace App\Services\Admin\Auth;

use App\Models\User;
use App\Services\Shared\Auth\AccountStatus;
use Illuminate\Support\Facades\DB;

final class AdminAccess
{
    public function __construct(private AccountStatus $status) {}
    // Composite pages still render several demo tabs together. Require every relevant
    // view permission until the next phase separates and authorizes each operation.
    public const RETIRED_PERMISSIONS = ['support.view','support.reply','support.manage'];
    public const SECTIONS = [
        'dashboard'=>['dashboard.view'],
        'store'=>['categories.view','products.view','inventory.view'],
        'sales'=>['orders.view','payments.view','refunds.view','returns.view','invoices.view','reports.view'],
        'customers'=>['customers.view','employees.view','roles.view','audit.view'],
        'marketing'=>['offers.view','advertisements.view'],
        'engagement'=>['chat.view','reviews.view'],
        'system'=>['settings.view','financial_settings.view','delivery.view','backups.view','notifications.view','pages.view','content.view'],
        'notifications'=>['notifications.view'], 'profile'=>[],
    ];

    public function permissions(User $u): array
    {
        if (!$this->status->staff($u)||!$this->status->active($u)||$u->must_change_password||!$u->email_verified_at) return [];
        return DB::table('role_permissions as rp')->join('permissions as p','p.id','=','rp.permission_id')
            ->where('rp.role_id',$u->role_id)->where('p.is_active',true)->whereNotIn('p.code',self::RETIRED_PERMISSIONS)->pluck('p.code')->all();
    }
    public static function canSeeSection(string $section,array $permissions): bool
    {
        if(!array_key_exists($section,self::SECTIONS))return false;
        if(in_array($section,['customers','store','sales','marketing','system','engagement'],true))return (bool)array_intersect(self::SECTIONS[$section],$permissions);
        return !array_diff(self::SECTIONS[$section],$permissions);
    }
    public function section(User $u,string $section): bool
    {
        return $this->status->staff($u)&&$this->status->active($u)&&!$u->must_change_password&&$u->email_verified_at&&array_key_exists($section,self::SECTIONS)
            && self::canSeeSection($section,$this->permissions($u));
    }
    public function destination(User $u, ?array $intended = null): string
    {
        $section = $intended['section'] ?? null;
        if (($intended['area'] ?? null) === 'admin' && is_string($section) && $this->section($u,$section)) {
            return $this->url($section);
        }
        foreach (array_keys(self::SECTIONS) as $section) {
            if ($this->section($u,$section)) return $this->url($section);
        }
        abort(403);
    }

    private function url(string $section): string
    {
        return $section === 'notifications' ? route('admin.notifications') : route('admin.preview',['section'=>$section]);
    }
}

