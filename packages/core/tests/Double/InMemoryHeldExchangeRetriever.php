<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the exchanges that the in-memory repository saved, as the adapter reads their items. It reads a holder's
 * agenda as the adapter reads its links: the exchanges still planned, sorted by their moment then their id.
 */
final readonly class InMemoryHeldExchangeRetriever implements HeldExchangeRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    /**
     * @param list<ExchangeId> $ids
     */
    public function ofIds(AccountId $accountId, array $ids): array
    {
        $kept = array_filter(
            array_map(fn (ExchangeId $id): ?Exchange => $this->database->exchange($id->value), $ids),
            static fn (?Exchange $exchange): bool => null !== $exchange && $exchange->accountId()->equals($accountId),
        );

        return array_values(array_map(self::heldExchangeOf(...), $kept));
    }

    public function plannedBy(AccountId $accountId, MemberId $holder, \DateTimeImmutable $from): array
    {
        $planned = array_values(array_filter($this->database->exchanges(), static function (Exchange $exchange) use ($accountId, $holder, $from): bool {
            $state = StateOf::the($exchange);

            return ExchangeStatus::Planned === $state->object('status', ExchangeStatus::class) && $exchange->accountId()->equals($accountId) && $state->object('createdBy', MemberId::class)->equals($holder) && $state->object('facts', ExchangeFacts::class)->occurredAt >= $from;
        }));
        usort($planned, static fn (Exchange $a, Exchange $b): int => [StateOf::the($a)->object('facts', ExchangeFacts::class)->occurredAt, (string) $a->id()] <=> [StateOf::the($b)->object('facts', ExchangeFacts::class)->occurredAt, (string) $b->id()]);

        return array_map(self::heldExchangeOf(...), $planned);
    }

    private static function heldExchangeOf(Exchange $exchange): HeldExchange
    {
        $state = StateOf::the($exchange);
        $facts = $state->object('facts', ExchangeFacts::class);

        return new HeldExchange(
            (string) $state->object('id', ExchangeId::class),
            (string) $state->object('createdBy', MemberId::class),
            $state->object('status', ExchangeStatus::class)->value,
            $facts->channel->value,
            $facts->direction->value,
            $facts->occurredAt,
            $facts->duration?->minutes,
            $facts->place,
            $facts->link?->url,
            $facts->linkRequested,
            $state->objectOrNull('contact', ContactId::class)?->value,
            array_map(strval(...), $state->listOf('keptFor', OrganizationId::class)),
            $state->bool('bookedByLink'),
        );
    }
}
