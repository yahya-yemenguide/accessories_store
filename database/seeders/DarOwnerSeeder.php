<?php

namespace Database\Seeders;

use App\Services\Shared\Auth\AccountService;
use Illuminate\Database\Seeder;
use Illuminate\Validation\ValidationException;

/** Shared bootstrap; never exposes a public default password or replaces an owner. */
class DarOwnerSeeder extends Seeder
{
    public function run(): void
    {
        $allowMissing = PHP_SAPI === 'cli' && getenv('DAR_ALLOW_MISSING_OWNER') === '1';
        $accounts=app(AccountService::class);
        // In browser-setup mode the reference seeder may run without owner credentials.
        if ($accounts->setupEnabled() && !$allowMissing) {
            $this->command?->info($accounts->ownerSetupAvailable()
                ? 'Owner creation deferred to the protected browser setup.'
                : 'Owner setup already closed. No account modified.');
            return;
        }
        try {
            $owner=$accounts->provisionOwner([
                'name'=>config('dar-owner.name'), 'email'=>config('dar-owner.email'),
                'username'=>config('dar-owner.username'), 'password'=>config('dar-owner.password'),
            ],$allowMissing);
        } catch (ValidationException $e) {
            throw new \RuntimeException('Configured owner email or username already belongs to an existing account. No changes made.');
        } catch (\DomainException $e) {
            throw new \RuntimeException($e->getMessage());
        }
        $this->command?->info($owner
            ? 'Initial owner created. Sign in, verify email OTP, and change the temporary password.'
            : 'Owner setup is closed or users table is not empty. No account created or modified.');
    }
}
