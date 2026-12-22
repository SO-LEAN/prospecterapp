<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Exchange\FirstCampaignExchange;
use Prospecter\Core\Prospecting\Application\Port\CampaignExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads each contact's timeline (GSI1, `ExchangeKeys::timeline`), which `DynamoExchangeRepository` writes. It reads
 * the documents for their campaign and their moment only, and restores no exchange (ADR 0088, 0195, 0261).
 */
final readonly class DynamoCampaignExchangeRetriever implements CampaignExchangeRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    /**
     * @param list<ContactId> $contacts
     *
     * @return list<FirstCampaignExchange>
     */
    public function firstOf(AccountId $accountId, CampaignId $campaign, array $contacts): array
    {
        return array_values(array_filter(array_map(fn (ContactId $contact): ?FirstCampaignExchange => $this->firstExchangeOf($accountId, $campaign, $contact), $contacts)));
    }

    private function firstExchangeOf(AccountId $accountId, CampaignId $campaign, ContactId $contact): ?FirstCampaignExchange
    {
        $moments = array_map(
            static fn (array $item): \DateTimeImmutable => ExchangeDocument::occurredAtOf(Typed::document($item['exchange'])),
            array_filter(
                $this->prospectingTable->query(ExchangeKeys::timeline($accountId->value, $contact->value), Table::BY_GSI1),
                static fn (array $item): bool => ExchangeDocument::namesTheCampaign($item, $campaign),
            ),
        );

        return [] === $moments ? null : new FirstCampaignExchange($contact->value, min($moments));
    }
}
