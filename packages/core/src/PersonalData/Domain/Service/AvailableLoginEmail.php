<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Service;

use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Port\LoginEmails;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The email a member signs in with, as their profile may hold it: none while the member has no credentials, and none
 * while another member profile of the account holds it, since two of them cannot share an email (ADR 0031).
 */
final readonly class AvailableLoginEmail
{
    public function __construct(private LoginEmails $loginEmails, private PersonRepository $persons)
    {
    }

    public function of(MemberId $member, AccountId $accountId, PersonId $profile): ?Email
    {
        $loginEmail = $this->loginEmails->of($member);

        if (null === $loginEmail || $this->persons->isEmailUsed($accountId, Purpose::Membership, $loginEmail, except: $profile)) {
            return null;
        }

        return $loginEmail;
    }
}
