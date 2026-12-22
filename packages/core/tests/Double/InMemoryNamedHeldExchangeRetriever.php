<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Agenda\NamedHeldExchange;
use Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Application\Port\NamedHeldExchangeRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The DynamoDB retriever in the scenarios. It names the held exchanges by the organizations the repository still
 * keeps, read without their getters.
 */
final readonly class InMemoryNamedHeldExchangeRetriever implements NamedHeldExchangeRetriever
{
    public function __construct(private InMemoryHeldExchangeRetriever $heldExchanges, private InMemoryDatabase $database)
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
        $named = array_map(fn (HeldExchange $exchange): NamedHeldExchange => new NamedHeldExchange($exchange, $this->namesOf($exchange)), $exchanges);

        return array_values(array_filter($named, static fn (NamedHeldExchange $exchange): bool => $exchange->isStillKept()));
    }

    /**
     * @return array<string, string>
     */
    private function namesOf(HeldExchange $exchange): array
    {
        $names = [];
        foreach ($exchange->organizationIds as $id) {
            $organization = $this->database->organization($id);
            if (null !== $organization) {
                $names[$id] = self::nameOf($organization);
            }
        }

        return $names;
    }

    private static function nameOf(Organization $organization): string
    {
        $identity = StateOf::the($organization)->object('legalIdentity', LegalIdentity::class);

        return $identity->corporateName ?? $identity->fullName();
    }
}
