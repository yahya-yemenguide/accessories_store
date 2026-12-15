<?php
namespace App\Services\Shared\Auth;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class LoginAudit
{
    public function write(Request $r, string $action, string $result, ?User $user=null): void
    {
        try {
            DB::table('audit_logs')->insert([
                'actor_id'=>$user?->id,'action_code'=>$action,'entity_type'=>'users','entity_id'=>$user?->id,
                'description'=>$action,'result'=>$result,'ip_address'=>$r->ip(),
                'user_agent'=>mb_substr((string)$r->userAgent(),0,500),'created_at'=>now(),
            ]);
        } catch (\Throwable $e) { Log::warning('Dar login audit write failed'); }
    }
}
