<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ConsultWhoToFollowUp;

use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSummaryRetriever;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\FollowUpReason;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Rule\ToFollowUp;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the account's follow-ups whole, keeps those to follow up in their order (`ToFollowUp`), then names their
 * organizations.
 */
final readonly class ConsultWhoToFollowUpHandler implements QueryHandler
{
    public function __construct(
        private FollowUpRepository $followUps,
        private OrganizationSummaryRetriever $summaries,
        private Prospectors $prospectors,
    ) {
    }

    public function __invoke(ConsultWhoToFollowUp $query, ConsultWhoToFollowUpOutput $output): void
    {
        $accountId = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId))->accountId;
        $toFollowUp = ToFollowUp::among($this->followUps->ofAccount($accountId), $query->at, $query->quietForDays);
        $followUps = array_column(array_map(static fn (FollowUp $followUp): array => [$followUp->organization()->value, $followUp], $toFollowUp), 1, 0);
        $organizations = $this->summaries->summariesOf($accountId, array_map(static fn (FollowUp $followUp): OrganizationId => $followUp->organization(), $toFollowUp));

        $output->present(new WhoToFollowUp(
            $query->quietForDays,
            array_map(static fn (FoundOrganization $organization): OrganizationToFollowUp => self::toFollowUp($organization, $followUps[$organization->id], $query), $organizations),
        ));
    }

    private static function toFollowUp(FoundOrganization $organization, FollowUp $followUp, ConsultWhoToFollowUp $query): OrganizationToFollowUp
    {
        return new OrganizationToFollowUp(
            id: $organization->id,
            name: $organization->fullName,
            reason: (ToFollowUp::reasonFor($followUp, $query->at, $query->quietForDays) ?? FollowUpReason::Quiet)->value,
            quietForDays: $followUp->quietDaysAsOf($query->at),
            lastExchangeAt: $followUp->lastExchange()?->at,
            lastExchangeChannel: $followUp->lastExchange()?->channel->value,
            missedCallAt: $followUp->missedCallAsOf($query->at)?->at,
        );
    }
}
