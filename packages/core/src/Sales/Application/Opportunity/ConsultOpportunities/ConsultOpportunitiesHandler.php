<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultOpportunities;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Exception\UnknownContact;
use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\Sales\Domain\Port\KnownContacts;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultOpportunitiesHandler implements QueryHandler
{
    public function __construct(
        private OpportunitySheetRetriever $opportunities,
        private Sellers $sellers,
        private DealOrganizations $organizations,
        private KnownContacts $contacts,
    ) {
    }

    public function __invoke(ConsultOpportunities $query, ConsultOpportunitiesOutput $output): void
    {
        $accountId = $this->sellers->accountOf(new MemberId($query->memberId));
        $opportunities = null === $query->contactId
            ? $this->opportunities->involving($accountId, new OrganizationId((string) $query->organizationId))
            : $this->opportunities->namingInterlocutor($accountId, $this->knownContact($accountId, new ContactId($query->contactId)));
        $opportunities = $this->namedAsProspectingNamesThem($accountId, $opportunities);
        usort($opportunities, self::openFirstThenNewest(...));

        $output->present(array_map(static fn (OpportunitySheet $opportunity): OpportunityInList => self::listed($opportunity, $query->organizationId), $opportunities));
    }

    private function knownContact(AccountId $accountId, ContactId $contact): ContactId
    {
        return $this->contacts->isAContactOf($accountId, $contact) ? $contact : throw UnknownContact::identifiedBy($contact);
    }

    /**
     * @param list<OpportunitySheet> $opportunities
     *
     * @return list<OpportunitySheet>
     */
    private function namedAsProspectingNamesThem(AccountId $accountId, array $opportunities): array
    {
        $organizations = array_unique(array_merge(...array_map(static fn (OpportunitySheet $opportunity): array => array_filter([$opportunity->organizationId, $opportunity->endClientId]), $opportunities)));
        $currentNames = $this->organizations->namesAmong($accountId, array_values(array_map(static fn (string $id): OrganizationId => new OrganizationId($id), $organizations)));

        return array_map(static fn (OpportunitySheet $opportunity): OpportunitySheet => $opportunity->namedAsProspectingNamesThem($currentNames), $opportunities);
    }

    /**
     * When the organization is its end client, the opportunity came through the organization it deals with.
     */
    private static function listed(OpportunitySheet $opportunity, ?string $organization): OpportunityInList
    {
        return null !== $organization && $opportunity->endClientId === $organization
            ? new OpportunityInList($opportunity, $opportunity->organizationId, $opportunity->organizationName)
            : new OpportunityInList($opportunity);
    }

    /**
     * The open ones first, the last opened first. Then the closed ones, the last closed first.
     */
    private static function openFirstThenNewest(OpportunitySheet $one, OpportunitySheet $other): int
    {
        return [null !== $one->closedAt, self::lastMomentOf($other)] <=> [null !== $other->closedAt, self::lastMomentOf($one)];
    }

    private static function lastMomentOf(OpportunitySheet $opportunity): \DateTimeImmutable
    {
        return $opportunity->closedAt ?? $opportunity->createdAt;
    }
}
