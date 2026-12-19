<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Connectors\Domain\Model\Channel;
use Prospecter\Core\Connectors\Domain\Model\ContactId;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Model\ExchangeStatus;
use Prospecter\Core\Connectors\Domain\Model\HeldExchange;
use Prospecter\Core\Connectors\Domain\Model\OrganizationId;
use Prospecter\Core\Connectors\Domain\Port\HeldExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\HeldExchangeResponse;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\KeptHeldExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewHeldExchangesService;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewPlannedExchanges;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\ViewPlannedExchangesService;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The API's anticorruption layer, in the scenarios (ADR 0045, 0089). Connectors reads an exchange as it is now from
 * Prospecting, asking about a set of one (ADR 0127). It also reads the exchanges that a holder planned from a given
 * moment on (ADR 0133).
 */
final readonly class ProspectingHeldExchanges implements HeldExchanges
{
    public function __construct(
        private ViewHeldExchangesService $viewHeldExchangesService,
        private ViewPlannedExchangesService $viewPlannedExchangesService,
    ) {
    }

    public function find(AccountId $accountId, ExchangeId $id): ?HeldExchange
    {
        $kept = new KeptHeldExchanges();
        ($this->viewHeldExchangesService)(new ViewHeldExchanges($accountId->value, [$id->value]), $kept);
        $held = $kept->exchanges[0] ?? null;

        return null === $held ? null : self::heldExchangeOf($held, $accountId);
    }

    public function plannedBy(AccountId $accountId, MemberId $holder, \DateTimeImmutable $from): array
    {
        $kept = new KeptHeldExchanges();
        ($this->viewPlannedExchangesService)(new ViewPlannedExchanges($accountId->value, $holder->value, $from), $kept);

        return array_map(static fn (HeldExchangeResponse $held): HeldExchange => self::heldExchangeOf($held, $accountId), $kept->exchanges);
    }

    private static function heldExchangeOf(HeldExchangeResponse $held, AccountId $accountId): HeldExchange
    {
        return new HeldExchange(
            new ExchangeId($held->exchangeId),
            $accountId,
            new MemberId($held->holderId),
            ExchangeStatus::from($held->status),
            Channel::tryFrom($held->channel),
            $held->startsAt,
            $held->durationInMinutes,
            $held->place ?? $held->link,
            null === $held->contactId ? null : new ContactId($held->contactId),
            null === $held->organizationId ? null : new OrganizationId($held->organizationId),
            $held->organizationName,
            $held->linkRequested,
            $held->bookedByLink,
        );
    }
}
