<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges;

use Prospecter\Core\Prospecting\Application\Agenda\NamedHeldExchange;
use Prospecter\Core\Prospecting\Application\Port\NamedHeldExchangeRetriever;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\HeldExchangeResponse;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchangesOutput;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchangesService;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the exchanges among these ids. A client asks about one exchange at a time.
 */
final readonly class ViewHeldExchangesHandler implements QueryHandler, ViewHeldExchangesService
{
    public function __construct(private NamedHeldExchangeRetriever $namedHeldExchangeRetriever)
    {
    }

    public function __invoke(ViewHeldExchanges $query, ViewHeldExchangesOutput $output): void
    {
        $held = $this->namedHeldExchangeRetriever->ofIds(new AccountId($query->accountId), array_map(static fn (string $id): ExchangeId => new ExchangeId($id), $query->exchangeIds));

        $output->present(array_map(static fn (NamedHeldExchange $exchange): HeldExchangeResponse => $exchange->published(), $held));
    }
}
