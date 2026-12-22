<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Agenda\NamedHeldExchange;
use Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\HeldExchangeRetriever;
use Prospecter\Core\Prospecting\Application\Port\NamedHeldExchangeRetriever;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the held exchanges, then their organizations' items in `BatchGetItem`s, once for all of them.
 */
final readonly class DynamoNamedHeldExchangeRetriever implements NamedHeldExchangeRetriever
{
    public function __construct(private HeldExchangeRetriever $heldExchanges, #[Target] private Table $prospectingTable)
    {
    }

    public function ofIds(AccountId $accountId, array $ids): array
    {
        return $this->named($this->heldExchanges->ofIds($accountId, $ids));
    }

    public function plannedBy(AccountId $accountId, MemberId $holder, \DateTimeImmutable $from): array
    {
        return $this->named($this->heldExchanges->plannedBy($accountId, $holder, $from));
    }

    /**
     * @param list<HeldExchange> $exchanges
     *
     * @return list<NamedHeldExchange>
     */
    private function named(array $exchanges): array
    {
        $names = $this->namesOf(self::organizationIdsOf($exchanges));
        $named = array_map(static fn (HeldExchange $exchange): NamedHeldExchange => self::namedBy($exchange, $names), $exchanges);

        return array_values(array_filter($named, static fn (NamedHeldExchange $exchange): bool => $exchange->isStillKept()));
    }

    /**
     * @param list<HeldExchange> $exchanges
     *
     * @return list<string>
     */
    private static function organizationIdsOf(array $exchanges): array
    {
        return array_values(array_unique(array_merge([], ...array_map(static fn (HeldExchange $exchange): array => $exchange->organizationIds, $exchanges))));
    }

    /**
     * @param array<string, string> $names
     */
    private static function namedBy(HeldExchange $exchange, array $names): NamedHeldExchange
    {
        $known = array_values(array_filter($exchange->organizationIds, static fn (string $id): bool => isset($names[$id])));

        return new NamedHeldExchange($exchange, array_combine($known, array_map(static fn (string $id): string => $names[$id], $known)));
    }

    /**
     * @param list<string> $organizationIds
     *
     * @return array<string, string> the name of each organization still known, by id
     */
    private function namesOf(array $organizationIds): array
    {
        $items = $this->prospectingTable->itemsInTheOrderOf(array_map(OrganizationKeys::organization(...), $organizationIds), OrganizationKeys::ORGANIZATION);
        $documents = Typed::documents(array_column($items, 'organization'));

        return array_column(array_map(static fn (array $document): array => [Typed::string($document['id']), self::nameOf($document['legalIdentity'])], $documents), 1, 0);
    }

    private static function nameOf(mixed $legalIdentity): string
    {
        $identity = Documents::legalIdentityOf($legalIdentity);

        return $identity->corporateName ?? $identity->fullName();
    }
}
