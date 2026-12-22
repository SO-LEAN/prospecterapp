<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads which of an account's organizations some emails designate, without restoring them (ADR 0088). It reads the
 * emails' reservations in the account.
 */
interface DesignatedOrganizationRetriever
{
    /**
     * @param list<Email> $emails
     *
     * @return array<string, OrganizationId> the organization that has each email, keyed by the email; an email no
     *                                       organization has is absent
     */
    public function withEmails(AccountId $accountId, array $emails): array;
}
