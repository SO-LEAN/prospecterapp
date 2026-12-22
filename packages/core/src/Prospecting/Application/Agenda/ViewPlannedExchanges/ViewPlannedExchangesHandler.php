<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewPlannedExchanges;

use Prospecter\Core\Prospecting\Application\Agenda\NamedHeldExchange;
use Prospecter\Core\Prospecting\Application\Port\NamedHeldExchangeRetriever;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\HeldExchangeResponse;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchangesOutput;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewPlannedExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewPlannedExchangesService;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the exchanges a member still has planned from a given moment, the soonest first. Prospecter pushes them into
 * the member's calendar (ADR 0133).
 */
final readonly class ViewPlannedExchangesHandler implements QueryHandler, ViewPlannedExchangesService
{
    public function __construct(private NamedHeldExchangeRetriever $namedHeldExchangeRetriever)
    {
    }

    public function __invoke(ViewPlannedExchanges $query, ViewHeldExchangesOutput $output): void
    {
        $planned = $this->namedHeldExchangeRetriever->plannedBy(new AccountId($query->accountId), new MemberId($query->holderId), $query->from);

        $output->present(array_map(static fn (NamedHeldExchange $exchange): HeldExchangeResponse => $exchange->published(), $planned));
    }
}
