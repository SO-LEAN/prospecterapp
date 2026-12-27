<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Revision;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Port\ExchangeFactsRetriever;
use Prospecter\Core\Prospecting\Contract\Service\ListExchangeFacts\ExchangeFactsResponse;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Search\Slice;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class DynamoExchangeFactsRetriever implements ExchangeFactsRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function of(ExchangeId $id): ExchangeFactsResponse
    {
        $item = $this->prospectingTable->item(ExchangeKeys::exchange($id->value), ExchangeKeys::EXCHANGE);

        return null === $item ? ExchangeFactsResponse::absent($id->value) : self::factsOf($item);
    }

    public function sliceOf(AccountId $accountId, ?string $after, int $max): Slice
    {
        $items = $this->prospectingTable->query(ExchangeKeys::ofAccount($accountId->value), Table::BY_GSI2, $after, $max + 1);

        return Documents::slice(array_map(self::factsOf(...), $items), $max, static fn (ExchangeFactsResponse $facts): string => $facts->exchangeId);
    }

    /**
     * @param array<string, mixed> $item
     */
    private static function factsOf(array $item): ExchangeFactsResponse
    {
        $exchange = Typed::document($item['exchange']);
        $facts = Typed::document($exchange['facts']);

        return new ExchangeFactsResponse(Typed::string($exchange['id']), Revision::of($item), true, ExchangeDocument::statusOf($exchange)->value, Documents::momentOf(Typed::string($facts['occurredAt'])), Typed::stringOrNull($exchange['contact']), Typed::stringOrNull($exchange['campaignId'] ?? null));
    }
}
