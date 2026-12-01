<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\StopProspecting;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Prospecting\Domain\Service\OrphanContacts;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Removes the organization alone. Its subsidiaries leave it through a reaction, one command per subsidiary
 * (DetachFromHoldingNoLongerProspected, ADR 0243).
 */
final readonly class StopProspectingHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OrganizationRepository $organizations,
        private Events $events,
        private OrphanContacts $orphans,
    ) {
    }

    public function __invoke(StopProspecting $command): void
    {
        $organization = $this->organizations->get(new OrganizationId($command->id));
        $organization->stopBeingProspected(by: new MemberId($command->prospectorId), at: $command->executedAt, orphans: $this->orphans);
        $this->organizations->remove($organization);
        $this->publishWhatHappenedTo($organization);
    }
}
