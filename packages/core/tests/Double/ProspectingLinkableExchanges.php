<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\KeptHeldExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchangesService;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\Sales\Domain\Model\LinkableExchange;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\LinkableExchanges;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer in the scenarios (ADR 0045, 0089, 0263): Prospecting's `ViewHeldExchangesService`,
 * asked about a set of one.
 */
final readonly class ProspectingLinkableExchanges implements LinkableExchanges
{
    public function __construct(private ViewHeldExchangesService $viewHeldExchangesService)
    {
    }

    public function exchange(AccountId $accountId, ExchangeId $exchange): ?LinkableExchange
    {
        $kept = new KeptHeldExchanges();
        ($this->viewHeldExchangesService)(new ViewHeldExchanges($accountId->value, [$exchange->value]), $kept);
        $held = $kept->exchanges[0] ?? null;

        return null === $held ? null : new LinkableExchange($exchange, array_map(static fn (string $organization): OrganizationId => new OrganizationId($organization), $held->organizationIds));
    }
}
