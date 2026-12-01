<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\AttachCollectedContact;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * A contact collected in PersonalData joins an organization it was collected for, and its collector is the author.
 * The policy sends one command per organization (ADR 0243). A client may have attached the contact to the organization
 * before this command ran. The organization already names the contact, so it stays as it is (ADR 0177). An
 * organization erased since is left alone: it is neither saved nor published.
 */
final readonly class AttachCollectedContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private OrganizationRepository $organizations, private Events $events)
    {
    }

    public function __invoke(AttachCollectedContact $command): void
    {
        $contact = new ContactId($command->contactId);
        try {
            $organization = $this->organizations->get(new OrganizationId($command->organizationId));
        } catch (UnknownOrganization) {
            return;
        }

        if ($organization->hasContact($contact)) {
            return;
        }

        $organization->addContact($contact, by: new MemberId($command->memberId), at: $command->executedAt);
        $this->organizations->save($organization);
        $this->publishWhatHappenedTo($organization);
    }
}
