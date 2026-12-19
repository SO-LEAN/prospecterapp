<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\HeldExchangeResponse;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\KeptHeldExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchangesService;
use Prospecter\Core\Sales\Application\Port\ExchangeMomentsRetriever;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer in the scenarios (ADR 0045, 0089): Prospecting's `ViewHeldExchangesService`, asked
 * once about every exchange.
 */
final readonly class ProspectingExchangeMoments implements ExchangeMomentsRetriever
{
    private const string CANCELLED = 'cancelled';

    public function __construct(private ViewHeldExchangesService $viewHeldExchangesService)
    {
    }

    public function momentsOf(AccountId $accountId, array $exchangeIds): array
    {
        $kept = new KeptHeldExchanges();
        ($this->viewHeldExchangesService)(new ViewHeldExchanges($accountId->value, $exchangeIds), $kept);
        $held = array_filter($kept->exchanges, static fn (HeldExchangeResponse $exchange): bool => self::CANCELLED !== $exchange->status);

        return array_combine(
            array_map(static fn (HeldExchangeResponse $exchange): string => $exchange->exchangeId, $held),
            array_map(static fn (HeldExchangeResponse $exchange): \DateTimeImmutable => $exchange->startsAt, $held),
        );
    }
}
