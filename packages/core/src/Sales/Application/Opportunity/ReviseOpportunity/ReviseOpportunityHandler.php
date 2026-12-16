<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ReviseOpportunity;

use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\Engagement;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Model\OpportunityName;
use Prospecter\Core\Sales\Domain\Model\OrganizationId;
use Prospecter\Core\Sales\Domain\Model\Revision;
use Prospecter\Core\Sales\Domain\Port\DealOrganizations;
use Prospecter\Core\Sales\Domain\Port\Interlocutors;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ReviseOpportunityHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OpportunityRepository $opportunities,
        private Sellers $sellers,
        private DealOrganizations $organizations,
        private Interlocutors $interlocutors,
        private Events $events,
    ) {
    }

    public function __invoke(ReviseOpportunity $command): void
    {
        $member = new MemberId($command->memberId);
        $gesture = new Gesture($this->sellers->accountOf($member), $member, $command->executedAt);
        $opportunity = $this->opportunities->get($gesture->accountId, new OpportunityId($command->opportunityId));
        $opportunity->revise($gesture, self::revisionOf($command), $this->organizations, $this->interlocutors);
        $this->opportunities->save($opportunity);
        $this->publishWhatHappenedTo($opportunity);
    }

    private static function revisionOf(ReviseOpportunity $command): Revision
    {
        return new Revision(
            OpportunityName::of($command->name),
            null === $command->endClientId ? null : new OrganizationId($command->endClientId),
            null === $command->interlocutorId ? null : new ContactId($command->interlocutorId),
            Engagement::of($command->dailyRate, $command->startsOn, $command->days),
            $command->notes,
        );
    }
}
