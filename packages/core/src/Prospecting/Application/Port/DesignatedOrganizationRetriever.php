<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface DesignatedOrganizationRetriever
{
    /**
     * @param list<Email> $emails
     *
     * @return array<string, OrganizationId> by email
     */
    public function withEmails(AccountId $accountId, array $emails): array;
}
