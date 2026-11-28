<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\ForgetTagsOfForgottenContact;

use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Repository\TaggingRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A contact that PersonalData forgot takes its tags with it (ADR 0138). When the command comes again, nothing is left
 * to forget.
 */
final readonly class ForgetTagsOfForgottenContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private TaggingRepository $taggings,
        private Events $events,
    ) {
    }

    public function __invoke(ForgetTagsOfForgottenContact $command): void
    {
        $tagging = $this->taggings->find(new AccountId($command->accountId), Holder::contact(new ContactId($command->contactId)));

        if (null !== $tagging) {
            $tagging->forget($command->executedAt);
            $this->taggings->remove($tagging);
            $this->publishWhatHappenedTo($tagging);
        }
    }
}
