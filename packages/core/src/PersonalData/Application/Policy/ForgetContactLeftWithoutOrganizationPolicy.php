<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Policy;

use Prospecter\Core\PersonalData\Application\Contact\ForgetContactLeftWithoutOrganization\ForgetContactLeftWithoutOrganization;
use Prospecter\Core\Prospecting\Contract\Event\ContactsLeftWithoutOrganization;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When contacts are left without an organization, the member whose gesture left them forgets them (ADR 0042, 0046),
 * one command per contact (ADR 0243). The event names the contacts, so the policy reads nothing.
 */
final readonly class ForgetContactLeftWithoutOrganizationPolicy implements Policy
{
    /**
     * @return array<string, ForgetContactLeftWithoutOrganization> by contact
     */
    public function __invoke(ContactsLeftWithoutOrganization $event): array
    {
        $commands = [];

        foreach ($event->contactIds as $contact) {
            $commands[$contact] = new ForgetContactLeftWithoutOrganization($event->memberId, $contact, $event->occurredAt);
        }

        return $commands;
    }
}
