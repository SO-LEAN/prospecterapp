<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Exchange\FirstCampaignExchange;
use Prospecter\Core\Prospecting\Application\Port\CampaignExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the campaign and the moment of the exchanges that the in-memory repository saved, as the adapter reads them
 * from each contact's timeline.
 */
final readonly class InMemoryCampaignExchangeRetriever implements CampaignExchangeRetriever
{
    public function __construct(private InMemoryDatabase $database)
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
            static fn (Exchange $exchange): \DateTimeImmutable => StateOf::the($exchange)->object('facts', ExchangeFacts::class)->occurredAt,
            array_filter(new InMemoryExchangeRepository($this->database)->withContact($contact, $accountId), static fn (Exchange $exchange): bool => true === StateOf::the($exchange)->objectOrNull('campaign', CampaignId::class)?->equals($campaign)),
        );

        return [] === $moments ? null : new FirstCampaignExchange($contact->value, min($moments));
    }
}
