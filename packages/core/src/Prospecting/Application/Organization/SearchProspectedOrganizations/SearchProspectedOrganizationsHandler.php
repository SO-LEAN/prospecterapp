<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Application\Port\FoundOrganizationRetriever;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSummaryRetriever;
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
 * Lists the newest organizations first from their own index. Another order, or the organizations without a next step,
 * come from the account's follow-ups, ordered and sliced in memory, then read by their keys.
 */
final readonly class SearchProspectedOrganizationsHandler implements QueryHandler
{
    public function __construct(
        private FoundOrganizationRetriever $foundOrganizationRetriever,
        private OrganizationSummaryRetriever $summaries,
        private FollowUpRepository $followUps,
        private Prospectors $prospectors,
    ) {
    }

    public function __invoke(SearchProspectedOrganizations $query, SearchProspectedOrganizationsOutput $output): void
    {
        $accountId = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId))->accountId;
        $search = SearchKey::of($query->query);
        $order = OrganizationOrder::from($query->order);

        if (OrganizationOrder::Newest === $order && !$query->withoutNextStep) {
            $page = $this->foundOrganizationRetriever->sliceProspectedBy($accountId, $search, $query->after, $query->max);
            $followUps = $this->followUps->ofOrganizations($accountId, array_map(static fn (FoundOrganization $organization): OrganizationId => new OrganizationId($organization->id), $page->organizations));
        } else {
            $followUps = FollowUpOrder::of($this->followUpsFoundBy($accountId, $search), $order, $query->withoutNextStep, $query->asOf);
            $page = $this->sliceOf($accountId, $followUps, $query->after, $query->max);
        }

        $output->present($page->with($this->followedUp($page->organizations, $followUps, $query->asOf)));
    }

    /**
     * @return list<FollowUp>
     */
    private function followUpsFoundBy(AccountId $accountId, ?SearchKey $search): array
    {
        $followUps = $this->followUps->ofAccount($accountId);

        if (null === $search) {
            return $followUps;
        }

        $found = array_flip(array_map(static fn (OrganizationId $organization): string => $organization->value, $this->foundOrganizationRetriever->idsFoundBy($accountId, $search)));

        return array_values(array_filter($followUps, static fn (FollowUp $followUp): bool => isset($found[$followUp->organization()->value])));
    }

    /**
     * The organizations that follow the cursor's in the ordered follow-ups. A cursor no longer listed ends the list.
     *
     * @param list<FollowUp> $ordered
     */
    private function sliceOf(AccountId $accountId, array $ordered, ?string $after, int $max): FoundOrganizationPage
    {
        $organizations = array_map(static fn (FollowUp $followUp): OrganizationId => $followUp->organization(), $ordered);
        $cursor = null === $after ? -1 : array_find_key($organizations, static fn (OrganizationId $organization): bool => $organization->value === $after) ?? count($organizations);
        $slice = array_slice($organizations, $cursor + 1, $max);
        $next = count($organizations) > $cursor + 1 + $max ? array_last($slice)?->value : null;

        return FoundOrganizationPage::of(new Slice($this->summaries->summariesOf($accountId, $slice), $next));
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
        ));
    }
}
