<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\DesignatedOrganizationRetriever;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Finds the organizations through their emails' reservations in the account (`EMAIL#`), which
 * `DynamoOrganizationRepository` writes. It reads them in one batch, and never reads the organizations (ADR 0088).
 */
final readonly class DynamoDesignatedOrganizationRetriever implements DesignatedOrganizationRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    /**
     * @param list<Email> $emails
     */
    public function withEmails(AccountId $accountId, array $emails): array
    {
        $emailsByReservation = array_combine(array_map(static fn (Email $email): string => OrganizationKeys::reservation(OrganizationKeys::EMAIL, $accountId->value, $email->value), $emails), array_map(static fn (Email $email): string => $email->value, $emails));
        $reservations = $this->prospectingTable->items(array_map(static fn (string $reservation): array => [$reservation, OrganizationKeys::EMAIL], array_keys($emailsByReservation)));
        $organizations = [];
        foreach ($reservations as $reservation) {
            $organizations[$emailsByReservation[Typed::string($reservation['PK'])]] = new OrganizationId(Typed::string($reservation['ownerId']));
        }

        return $organizations;
    }
}
