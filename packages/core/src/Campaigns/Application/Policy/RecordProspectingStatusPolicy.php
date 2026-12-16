<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Policy;

use Prospecter\Core\Campaigns\Application\Tagging\RecordProspectingStatus\RecordProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Model\HolderKind;
use Prospecter\Core\Prospecting\Contract\Event\ContactStatusChanged;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationStatusChanged;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When Prospecting says that the account's standing with an organization or a contact changed, Campaigns keeps the new
 * status, which sets the tag of that status (ADR 0138).
 */
final readonly class RecordProspectingStatusPolicy implements Policy
{
    public function __invoke(OrganizationStatusChanged|ContactStatusChanged $event): RecordProspectingStatus
    {
        [$kind, $id] = $event instanceof OrganizationStatusChanged
            ? [HolderKind::Organization, $event->organizationId]
            : [HolderKind::Contact, $event->contactId];

        return new RecordProspectingStatus(
            accountId: $event->accountId,
            holderKind: $kind->value,
            holderId: $id,
            executedAt: $event->occurredAt,
        );
    }
}
