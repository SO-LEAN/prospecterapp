<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Port\DesignatedOrganizationRetriever;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Finds the organizations that the in-memory repository saved by their emails, as the adapter finds them by their
 * emails' reservations in the account.
 */
final readonly class InMemoryDesignatedOrganizationRetriever implements DesignatedOrganizationRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<Email> $emails
     */
    public function withEmails(AccountId $accountId, array $emails): array
    {
        $organizations = [];
        foreach ($this->database->organizations() as $organization) {
            $email = $organization->contactDetails()->email;
            if ($organization->isProspectedBy($accountId) && null !== $email && in_array($email, $emails, false)) {
                $organizations[$email->value] = $organization->id();
            }
        }

        return $organizations;
    }
}
