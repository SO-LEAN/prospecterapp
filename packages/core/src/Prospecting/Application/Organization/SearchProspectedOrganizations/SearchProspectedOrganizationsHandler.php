<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\Prospecting\Application\Port\FoundOrganizationRetriever;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

final readonly class SearchProspectedOrganizationsHandler implements QueryHandler
{
    public function __construct(
        private FoundOrganizationRetriever $foundOrganizationRetriever,
        private FollowUpRepository $followUps,
        private Prospectors $prospectors,
    ) {
    }

    public function __invoke(SearchProspectedOrganizations $query, SearchProspectedOrganizationsOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $page = $this->foundOrganizationRetriever->sliceProspectedBy($prospector->accountId, SearchKey::of($query->query), $query->after, $query->max);

        $output->present($page->with($this->followedUp($prospector->accountId, $page->organizations, $query->asOf)));
    }

    /**
     * @param list<FoundOrganization> $organizations
     *
     * @return list<FoundOrganization>
     */
    private function followedUp(AccountId $accountId, array $organizations, \DateTimeImmutable $asOf): array
    {
        $followUps = [];

        foreach ($this->followUps->ofOrganizations($accountId, array_map(static fn (FoundOrganization $organization): OrganizationId => new OrganizationId($organization->id), $organizations)) as $followUp) {
            $followUps[$followUp->organization()->value] = $followUp;
        }

        return array_map(static fn (FoundOrganization $organization): FoundOrganization => isset($followUps[$organization->id]) ? self::following($organization, $followUps[$organization->id], $asOf) : $organization, $organizations);
    }

    private static function following(FoundOrganization $organization, FollowUp $followUp, \DateTimeImmutable $asOf): FoundOrganization
    {
        $next = $followUp->nextExchangeAsOf($asOf);

        return $organization->followedUp(
            lastExchangeAt: $followUp->lastExchange()?->at,
            lastExchangeChannel: $followUp->lastExchange()?->channel->value,
            nextExchangeAt: $next?->at,
            nextExchangeChannel: $next?->channel->value,
            nextToDoDueOn: $followUp->nextDue()?->day,
            openToDos: $followUp->openToDos(),
        );
    }
}
