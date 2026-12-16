<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Contract\Service\ConsultHeldExchanges\ConsultHeldExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ConsultHeldExchanges\ConsultHeldExchangesService;
use Prospecter\Core\Prospecting\Contract\Service\ConsultHeldExchanges\HeldExchangeResponse;
use Prospecter\Core\Prospecting\Contract\Service\ConsultHeldExchanges\KeptHeldExchanges;
use Prospecter\Core\Sales\Application\Port\ExchangeMomentsRetriever;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The API's anticorruption layer in the scenarios (ADR 0045, 0089): Prospecting's `ConsultHeldExchangesService`, asked
 * once about every exchange.
 */
final readonly class ProspectingExchangeMoments implements ExchangeMomentsRetriever
{
    private const string CANCELLED = 'cancelled';

    public function __construct(private ConsultHeldExchangesService $consultHeldExchangesService)
    {
    }

    public function momentsOf(AccountId $accountId, array $exchangeIds): array
    {
        $kept = new KeptHeldExchanges();
        ($this->consultHeldExchangesService)(new ConsultHeldExchanges($accountId->value, $exchangeIds), $kept);
        $held = array_filter($kept->exchanges, static fn (HeldExchangeResponse $exchange): bool => self::CANCELLED !== $exchange->status);

        return array_combine(
            array_map(static fn (HeldExchangeResponse $exchange): string => $exchange->exchangeId, $held),
            array_map(static fn (HeldExchangeResponse $exchange): \DateTimeImmutable => $exchange->startsAt, $held),
        );
    }
}
