<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ViewExchange;

use Prospecter\Core\Prospecting\Application\Port\ExchangeDetailRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads an exchange's detail. It gives its campaign's id, and the API asks Campaigns for the campaign's name
 * (ADR 0145, 0217).
 */
final readonly class ViewExchangeHandler implements QueryHandler
{
    public function __construct(private ExchangeDetailRetriever $exchangeDetailRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(ViewExchange $query, ViewExchangeOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));

        $output->present($this->exchangeDetailRetriever->get(new ExchangeId($query->id), $prospector));
    }
}
