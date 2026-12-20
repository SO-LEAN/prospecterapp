<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ViewExchange;

use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Application\Port\ExchangeDetailRetriever;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSheetRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads an exchange's detail. It gives its campaign's id, and the API asks Campaigns for the campaign's name
 * (ADR 0145, 0217).
 */
final readonly class ViewExchangeHandler implements QueryHandler
{
    public function __construct(
        private ExchangeDetailRetriever $exchangeDetailRetriever,
        private Prospectors $prospectors,
        private OrganizationSheetRetriever $organizationSheetRetriever,
    ) {
    }

    public function __invoke(ViewExchange $query, ViewExchangeOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $exchange = $this->exchangeDetailRetriever->get(new ExchangeId($query->id), $prospector, $query->asOf, $query->movedFrom);

        $output->present($exchange, $this->organizationItselfOf($exchange));
    }

    /**
     * An exchange with no contact is held with the organization itself. Stopping prospecting erases the organization
     * at once and its exchanges later: until then, the exchange is read without it.
     */
    private function organizationItselfOf(ExchangeDetail $exchange): ?OrganizationSheet
    {
        return null === $exchange->personId ? $this->organizationStillKnown($exchange->organizationIds[0]) : null;
    }

    private function organizationStillKnown(string $id): ?OrganizationSheet
    {
        try {
            return $this->organizationSheetRetriever->get(new OrganizationId($id));
        } catch (UnknownOrganization) {
            return null;
        }
    }
}
