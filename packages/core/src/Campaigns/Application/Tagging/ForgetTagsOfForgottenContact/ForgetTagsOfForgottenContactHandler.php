<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ForgetTagsOfForgottenContact;

use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Repository\ProspectingStatusRepository;
use Prospecter\Core\Campaigns\Domain\Repository\TaggingRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A contact that PersonalData forgot takes its tags and its status with it (ADR 0138). When the command comes again,
 * nothing is left to forget.
 */
final readonly class ForgetTagsOfForgottenContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private TaggingRepository $taggings,
        private Events $events,
        private ProspectingStatusRepository $statuses,
    ) {
    }

    public function __invoke(ForgetTagsOfForgottenContact $command): void
    {
        $accountId = new AccountId($command->accountId);
        $holder = Holder::contact(new ContactId($command->contactId));
        $this->statuses->forget($accountId, $holder);
        $tagging = $this->taggings->find($accountId, $holder);

        if (null !== $tagging) {
            $tagging->forget($command->executedAt);
            $this->taggings->remove($tagging);
            $this->publishWhatHappenedTo($tagging);
        }
    }
}
