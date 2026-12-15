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

/** Create the initial owner only on an empty users table, during installation. */
class DarOwnerSeeder extends Seeder
{
    public function run(): void
    {
        $created = DB::transaction(function (): bool {
            // Include soft-deleted rows: never silently recreate a removed owner.
            if (DB::table('users')->exists()) {
                return false;
            }

            // Serialize competing bootstrap calls using the existing unique owner role.
            $role = DB::table('roles')->where('code', 'owner')->lockForUpdate()->first();
            if (!$role) {
                throw new RuntimeException('Owner role missing. Seed DarAlKurdiFoundationSeeder first.');
            }
            // Locking read rechecks the empty table after obtaining the role lock.
            if (DB::table('users')->select('id')->orderBy('id')->lockForUpdate()->first()) {
                return false;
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
                // Do not echo any submitted secret or identifier in the exception.
                throw new RuntimeException('Set valid DAR_OWNER_EMAIL, DAR_OWNER_USERNAME and DAR_OWNER_PASSWORD in .env. Password must be at least 12 characters and at most 72 bytes.');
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

            return true;
        });

        $this->command?->info($created
            ? 'Initial owner created. Sign in, verify email OTP, and change the temporary password.'
            : 'Users table is not empty. No account created or modified.');
    }
}
