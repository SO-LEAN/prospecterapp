<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\PersonalData\Contract\Event\ContactCollected;
use Prospecter\Core\Prospecting\Application\Contact\AttachCollectedContact\AttachCollectedContact;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When PersonalData collects a contact, the contact is attached to the organizations it was collected for, one command
 * per organization (ADR 0243). The event names them, so the policy reads nothing.
 */
final readonly class AttachCollectedContactPolicy implements Policy
{
    /**
     * @return array<string, AttachCollectedContact> by organization
     */
    public function __invoke(ContactCollected $event): array
    {
        $commands = [];

        foreach ($event->organizationIds as $organization) {
            $commands[$organization] = new AttachCollectedContact(
                memberId: $event->memberId,
                contactId: $event->personId,
                organizationId: $organization,
                executedAt: $event->occurredAt,
            );
        }

        return $commands;
    }
}
