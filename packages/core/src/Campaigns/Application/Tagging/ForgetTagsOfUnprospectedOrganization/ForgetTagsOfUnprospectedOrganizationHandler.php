<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ForgetTagsOfUnprospectedOrganization;

use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Repository\ProspectingStatusRepository;
use Prospecter\Core\Campaigns\Domain\Repository\TaggingRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * An organization that the account no longer prospects takes its tags and its status with it (ADR 0138). When the
 * command comes again, nothing is left to forget.
 */
final readonly class ForgetTagsOfUnprospectedOrganizationHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private TaggingRepository $taggings,
        private Events $events,
        private ProspectingStatusRepository $statuses,
    ) {
    }

    public function __invoke(ForgetTagsOfUnprospectedOrganization $command): void
    {
        $accountId = new AccountId($command->accountId);
        $holder = Holder::organization(new OrganizationId($command->organizationId));
        $this->statuses->forget($accountId, $holder);
        $tagging = $this->taggings->find($accountId, $holder);

        if (null !== $tagging) {
            $tagging->forget($command->executedAt);
            $this->taggings->remove($tagging);
            $this->publishWhatHappenedTo($tagging);
        }
    }
}
