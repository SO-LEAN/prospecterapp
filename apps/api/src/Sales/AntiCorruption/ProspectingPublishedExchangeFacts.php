<?php

declare(strict_types=1);

namespace App\Sales\AntiCorruption;

use Prospecter\Core\Prospecting\Contract\Service\ListExchangeFacts\ExchangeFactsResponse;
use Prospecter\Core\Prospecting\Contract\Service\ListExchangeFacts\KeptExchangeFacts;
use Prospecter\Core\Prospecting\Contract\Service\ListExchangeFacts\ListExchangeFacts;
use Prospecter\Core\Prospecting\Contract\Service\ListExchangeFacts\ListExchangeFactsService;
use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Port\PublishedExchangeFacts;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/** Anticorruption layer (ADR 0045, 0089, 0217): the facts that Prospecting gives again, slice by slice, in Sales' terms. */
final readonly class ProspectingPublishedExchangeFacts implements PublishedExchangeFacts
{
    private const int SLICE = 100;

    public function __construct(private ListExchangeFactsService $listExchangeFactsService)
    {
    }

    public function of(AccountId $accountId): iterable
    {
        $after = null;

        do {
            $kept = new KeptExchangeFacts();
            ($this->listExchangeFactsService)(new ListExchangeFacts($accountId->value, $after, self::SLICE), $kept);

            yield from array_map(static fn (ExchangeFactsResponse $facts): ExchangeFact => new ExchangeFact($accountId, new ExchangeId($facts->exchangeId), $facts->revision, $facts->present, $facts->status, $facts->notedAt), $kept->facts);

            $after = $kept->next;
        } while (null !== $after);
    }
}
