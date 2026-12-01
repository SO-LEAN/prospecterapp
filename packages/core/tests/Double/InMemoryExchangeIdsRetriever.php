<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Port\ExchangeIdsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The DynamoDB retriever in the scenarios. It reads the ids of the exchanges the repository keeps.
 */
final readonly class InMemoryExchangeIdsRetriever implements ExchangeIdsRetriever
{
    public function __construct(private InMemoryExchangeRepository $exchanges)
    {
    }

    public function withContact(ContactId $contact, AccountId $accountId): array
    {
        return self::idsOf($this->exchanges->withContact($contact, $accountId));
    }

    public function keptFor(OrganizationId $organization): array
    {
        return self::idsOf($this->exchanges->keptFor($organization));
    }

    /**
     * @param list<Exchange> $exchanges
     *
     * @return list<string>
     */
    private static function idsOf(array $exchanges): array
    {
        return array_map(static fn (Exchange $exchange): string => $exchange->id()->value, $exchanges);
    }
}
