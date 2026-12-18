<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Application\Port\FoundContactRetriever;
use Prospecter\Core\Prospecting\Application\Port\FoundOrganizationRetriever;
use Prospecter\Core\Prospecting\Application\Port\OrganizationOfContactRetriever;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSummaryRetriever;
use Prospecter\Core\Prospecting\Application\Port\TaggedOrganizations;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationOrder;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Rule\FollowUpOrder;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;
use Prospecter\Core\SharedKernel\Domain\Search\Slice;

/**
 * Lists the newest organizations first from their own index. A search finds them by their own keys and by their
 * contacts' names, which PersonalData finds for the member. Another order, the organizations without a next step, or
 * those with given prospecting statuses or temperatures, come from the account's follow-ups, filtered, ordered and
 * sliced in memory. Then the organizations are read by their keys.
 */
final readonly class SearchProspectedOrganizationsHandler implements QueryHandler
{
    public function __construct(
        private FoundOrganizationRetriever $foundOrganizationRetriever,
        private OrganizationSummaryRetriever $summaries,
        private FollowUpRepository $followUps,
        private Prospectors $prospectors,
        private FoundContactRetriever $foundContactRetriever,
        private OrganizationOfContactRetriever $organizationOfContactRetriever,
        private TaggedOrganizations $taggedOrganizations,
    ) {
    }

    public function __invoke(SearchProspectedOrganizations $query, SearchProspectedOrganizationsOutput $output): void
    {
        $prospectorId = new MemberId($query->prospectorId);
        $accountId = $this->prospectors->prospectorFrom($prospectorId)->accountId;
        $search = SearchKey::of($query->query);
        $order = OrganizationOrder::from($query->order);
        $contactsFound = null === $search ? [] : $this->contactsFoundByOrganization($prospectorId, $accountId, $query->query);
        $tagged = [] === $query->tags ? null : $this->taggedOrganizations->carrying($accountId, $query->tags);
        $found = $tagged ?? (null === $search ? null : $this->idsFoundBy($accountId, $search, array_keys($contactsFound)));

        if (OrganizationOrder::Newest === $order && !$query->withoutNextStep && [] === $query->statuses && [] === $query->temperatures) {
            $kept = null === $found ? null : self::newestFirst($found);
            $page = null === $kept ? $this->foundOrganizationRetriever->sliceProspectedBy($accountId, null, $query->after, $query->max) : $this->sliceOf($accountId, $kept, $query->after, $query->max);
            $followUps = $this->followUps->ofOrganizations($accountId, array_map(static fn (FoundOrganization $organization): OrganizationId => new OrganizationId($organization->id), $page->organizations));
        } else {
            $followUps = FollowUpOrder::of(self::withTheTemperatures(self::withTheStatuses($this->followUpsFoundBy($accountId, $found), $query->statuses), $query->temperatures, $query->asOf), $order, $query->withoutNextStep, $query->asOf);
            $kept = array_map(static fn (FollowUp $followUp): OrganizationId => $followUp->organization(), $followUps);
            $page = $this->sliceOf($accountId, $kept, $query->after, $query->max);
        }

        $page = null === $tagged ? $page : $page->counted(count($kept ?? []));
        $output->present($page->with(self::withContactsFound($this->followedUp($page->organizations, $followUps, $query->asOf), $contactsFound)));
    }

    /**
     * The contacts the member finds by their name, grouped by the organizations of the account that name them.
     *
     * @return array<string, list<string>> the contacts' ids, by organization id
     */
    private function contactsFoundByOrganization(MemberId $prospectorId, AccountId $accountId, string $search): array
    {
        $contacts = $this->foundContactRetriever->foundBy($prospectorId, $search);
        $byOrganization = [];

        foreach ($this->organizationOfContactRetriever->ofContacts($contacts, $accountId) as $contact => $organizations) {
            foreach ($organizations as $organization) {
                $byOrganization[$organization->id][] = $contact;
            }
        }

        return $byOrganization;
    }

    /**
     * The organizations the search finds by their own keys, and those whose contacts it finds.
     *
     * @param list<int|string> $namingAContactFound
     *
     * @return list<OrganizationId>
     */
    private function idsFoundBy(AccountId $accountId, SearchKey $search, array $namingAContactFound): array
    {
        $found = array_map(static fn (OrganizationId $organization): string => $organization->value, $this->foundOrganizationRetriever->idsFoundBy($accountId, $search));

        return array_map(static fn (string $id): OrganizationId => new OrganizationId($id), array_values(array_unique([...$found, ...array_map(strval(...), $namingAContactFound)])));
    }

    /**
     * The newest first: their ids are UUID v7, ordered by their creation.
     *
     * @param list<OrganizationId> $organizations
     *
     * @return list<OrganizationId>
     */
    private static function newestFirst(array $organizations): array
    {
        usort($organizations, static fn (OrganizationId $a, OrganizationId $b): int => strcmp($b->value, $a->value));

        return $organizations;
    }

    /**
     * @param list<OrganizationId>|null $found the organizations a search found, none without a search
     *
     * @return list<FollowUp>
     */
    private function followUpsFoundBy(AccountId $accountId, ?array $found): array
    {
        $followUps = $this->followUps->ofAccount($accountId);

        if (null === $found) {
            return $followUps;
        }

        $kept = array_flip(array_map(static fn (OrganizationId $organization): string => $organization->value, $found));

        return array_values(array_filter($followUps, static fn (FollowUp $followUp): bool => isset($kept[$followUp->organization()->value])));
    }

    /**
     * @param list<FollowUp> $followUps
     * @param list<string>   $statuses  none keeps them all
     *
     * @return list<FollowUp>
     */
    private static function withTheStatuses(array $followUps, array $statuses): array
    {
        return [] === $statuses ? $followUps : array_values(array_filter($followUps, static fn (FollowUp $followUp): bool => in_array($followUp->prospectingStatus()->value, $statuses, true)));
    }

    /**
     * @param list<FollowUp> $followUps
     * @param list<string>   $temperatures none keeps them all
     *
     * @return list<FollowUp>
     */
    private static function withTheTemperatures(array $followUps, array $temperatures, \DateTimeImmutable $asOf): array
    {
        return [] === $temperatures ? $followUps : array_values(array_filter($followUps, static fn (FollowUp $followUp): bool => in_array($followUp->temperatureAsOf($asOf)->value, $temperatures, true)));
    }

    /**
     * The organizations that follow the cursor's in the ordered list. A cursor no longer listed ends the list.
     *
     * @param list<OrganizationId> $organizations
     */
    private function sliceOf(AccountId $accountId, array $organizations, ?string $after, int $max): FoundOrganizationPage
    {
        $cursor = null === $after ? -1 : array_find_key($organizations, static fn (OrganizationId $organization): bool => $organization->value === $after) ?? count($organizations);
        $slice = array_slice($organizations, $cursor + 1, $max);
        $next = count($organizations) > $cursor + 1 + $max ? array_last($slice)?->value : null;

        return FoundOrganizationPage::of(new Slice($this->summaries->summariesOf($accountId, $slice), $next));
    }

    /**
     * @param list<FoundOrganization>     $organizations
     * @param array<string, list<string>> $contactsFound
     *
     * @return list<FoundOrganization>
     */
    private static function withContactsFound(array $organizations, array $contactsFound): array
    {
        return array_map(static fn (FoundOrganization $organization): FoundOrganization => $organization->foundBy($contactsFound[$organization->id] ?? []), $organizations);
    }

    /**
     * @param list<FoundOrganization> $organizations
     * @param list<FollowUp>          $followUps
     *
     * @return list<FoundOrganization>
     */
    private function followedUp(array $organizations, array $followUps, \DateTimeImmutable $asOf): array
    {
        $byOrganization = array_column(array_map(static fn (FollowUp $followUp): array => [$followUp->organization()->value, $followUp], $followUps), 1, 0);

        return array_map(static fn (FoundOrganization $organization): FoundOrganization => isset($byOrganization[$organization->id]) ? self::following($organization, $byOrganization[$organization->id], $asOf) : $organization, $organizations);
    }

    private static function following(FoundOrganization $organization, FollowUp $followUp, \DateTimeImmutable $asOf): FoundOrganization
    {
        $next = $followUp->nextExchangeAsOf($asOf);

        return $organization->followedUp(new FoundFollowUp(
            lastExchangeAt: $followUp->lastExchange()?->at,
            lastExchangeChannel: $followUp->lastExchange()?->channel->value,
            nextExchangeAt: $next?->at,
            nextExchangeChannel: $next?->channel->value,
            openToDos: $followUp->openToDos(),
            nextToDoDueOn: $followUp->nextDue()?->day,
            prospectingStatus: $followUp->prospectingStatus()->value,
            temperature: $followUp->temperatureAsOf($asOf)->value,
        ));
    }
}
