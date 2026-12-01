<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\DetachFromHoldingNoLongerProspected;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A holding that is no longer prospected leaves its subsidiaries. The policy sends one command per subsidiary
 * (ADR 0243). A subsidiary erased, detached or attached to another holding since is left alone: it is neither saved
 * nor published.
 */
final readonly class DetachFromHoldingNoLongerProspectedHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private OrganizationRepository $organizations, private Events $events)
    {
    }

    public function __invoke(DetachFromHoldingNoLongerProspected $command): void
    {
        try {
            $subsidiary = $this->organizations->get(new OrganizationId($command->organizationId));
        } catch (UnknownOrganization) {
            return;
        }

        if (!$subsidiary->isSubsidiaryOf(new OrganizationId($command->holdingId))) {
            return;
        }

        $subsidiary->detachFromHolding(by: new MemberId($command->memberId), at: $command->executedAt);
        $this->organizations->save($subsidiary);
        $this->publishWhatHappenedTo($subsidiary);
    }
}
