<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Shared\Auth\AccountStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

/** Initial owner bootstrap; a nonempty database requires explicit CLI opt-in. */
class DarOwnerSeeder extends Seeder
{
    public function run(): void
    {
        // A temporary process environment variable, not a public route or permanent setting.
        $allowMissing = PHP_SAPI === 'cli' && getenv('DAR_ALLOW_MISSING_OWNER') === '1';

        $result = DB::transaction(function () use ($allowMissing): string {
            if (!$allowMissing && DB::table('users')->exists()) {
                return 'Users table is not empty. No account created or modified.';
            }

            // Serialize bootstrap operations using the unique owner role.
            $role = DB::table('roles')->where('code', 'owner')->lockForUpdate()->first();
            if (!$role) {
                throw new RuntimeException('Owner role missing. Seed DarAlKurdiFoundationSeeder first.');
            }

            if (!$allowMissing && DB::table('users')->select('id')->orderBy('id')->lockForUpdate()->first()) {
                return 'Users table is not empty. No account created or modified.';
            }

            // Include deleted rows and unexpected account types; never recreate or
            // silently promote an existing owner, including a suspended/deleted one.
            if (DB::table('users')->where('role_id', $role->id)->lockForUpdate()->first()) {
                return 'An account already holds the owner role (including inactive/deleted accounts). No changes made.';
            }

            $status = app(AccountStatus::class);
            $active = $status->statusId('accounts', 'active');
            $roleActive = $status->statusId('roles', 'active');
            if ($active === null || $roleActive === null || (int) $role->status_id !== $roleActive) {
                throw new RuntimeException('Owner role or account status is not active. No account created.');
            }

            $canOpenDashboard = DB::table('role_permissions as rp')
                ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
                ->where('rp.role_id', $role->id)
                ->where('p.code', 'dashboard.view')->where('p.is_active', true)->exists();
            if (!$canOpenDashboard) {
                throw new RuntimeException('Owner dashboard permission is missing. Review reference data before seeding.');
            }

            $name = trim((string) config('dar-owner.name'));
            $email = Str::lower(trim((string) config('dar-owner.email')));
            $username = Str::lower(trim((string) config('dar-owner.username')));
            $password = (string) config('dar-owner.password');
            if (Validator::make(compact('name', 'email', 'username', 'password'), [
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'username' => 'required|alpha_dash:ascii|max:100',
                'password' => 'required|string|min:12|max:72',
            ])->fails() || strlen($password) > 72) {
                throw new RuntimeException('Set valid DAR_OWNER_EMAIL, DAR_OWNER_USERNAME and DAR_OWNER_PASSWORD in .env. Password must be at least 12 characters and at most 72 bytes.');
            }

            // Never overwrite, reuse or elevate another account. Check even soft-deleted accounts.
            $conflict = DB::table('users')->where(function ($query) use ($email, $username) {
                $query->whereRaw('LOWER(email) = ?', [$email])
                    ->orWhereRaw('LOWER(username) = ?', [$username]);
            })->lockForUpdate()->first();
            if ($conflict) {
                throw new RuntimeException('Configured owner email or username already belongs to an existing account. Choose unused owner credentials. No changes made.');
            }

            $owner = new User();
            $owner->name = $name;
            $owner->email = $email;
            $owner->username = $username;
            $owner->password = Hash::make($password);
            $owner->account_type = 'admin';
            $owner->role_id = $role->id;
            $owner->status_id = $active;
            $owner->email_verified_at = null;
            $owner->must_change_password = true;
            $owner->save();

            return 'Initial owner created. Sign in, verify email OTP, and change the temporary password.';
        }, 3);

        $this->command?->info($result);
    }
}
