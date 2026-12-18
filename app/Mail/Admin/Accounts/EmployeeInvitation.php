<?php
namespace App\Mail\Admin\Accounts;

use Illuminate\Mail\Mailable;

/** Synchronous invitation: only the temporary onboarding credential is sent. */
final class EmployeeInvitation extends Mailable
{
    public function __construct(
        private string $employeeName,
        private string $username,
        private string $temporaryPassword,
        private string $loginUrl
    ) {}

    public function build(): static
    {
        return $this->from(config('mail.from.address'),\App\Services\Shared\System\StoreIdentity::current()['name'])->subject(\App\Services\Shared\System\StoreIdentity::current()['name'].' | دعوتك للانضمام إلى فريق العمل')
            ->view('emails.admin.accounts.employee-invitation', [
                'employeeName'=>$this->employeeName,'username'=>$this->username,
                'temporaryPassword'=>$this->temporaryPassword,'loginUrl'=>$this->loginUrl
            ]);
    }
}
