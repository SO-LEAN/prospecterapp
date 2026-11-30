<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\DetachForgottenContact;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Prospecting\Domain\Service\OrphanContacts;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An erased contact leaves one organization that names it, and the member who erased it is the author. The policy
 * sends one command per organization (ADR 0243). An organization gone, or that no longer names the contact, is left
 * as it is.
 */
final readonly class DetachForgottenContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OrganizationRepository $organizations,
        private Events $events,
        private OrphanContacts $orphans,
    ) {
    }

    public function __invoke(DetachForgottenContact $command): void
    {
        $contact = new ContactId($command->contactId);
        $organization = $this->organizations->ofIds([new OrganizationId($command->organizationId)])[0] ?? null;

        if ($organization?->hasContact($contact)) {
            $this->detach($organization, $contact, $command);
        }
    }

    private function detach(Organization $organization, ContactId $contact, DetachForgottenContact $command): void
    {
        $organization->removeContact($contact, by: new MemberId($command->memberId), at: $command->executedAt, orphans: $this->orphans);
        $this->organizations->save($organization);
        $this->publishWhatHappenedTo($organization);
    }
}
