<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\PersonalData\Domain\Port\LoginEmails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Authentication, in the scenarios: the email each member signs in with, as a scenario gives it.
 */
final class InMemoryLoginEmails implements LoginEmails
{
    /** @var array<string, Email> by member id */
    private array $emails = [];

    public function signsInWith(MemberId $member, Email $email): void
    {
        $this->emails[$member->value] = $email;
    }

    public function of(MemberId $member): ?Email
    {
        return $this->emails[$member->value] ?? null;
    }

    /**
     * Who signs in with the email, as authentication tells Accounts (`InMemoryLoginEmailHolders`).
     */
    public function holderOf(Email $email): ?MemberId
    {
        $member = array_find_key($this->emails, static fn (Email $loginEmail): bool => $loginEmail->equals($email));

        return null === $member ? null : new MemberId($member);
    }
}
