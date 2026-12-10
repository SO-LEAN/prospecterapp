<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ForgetInterlocutorOfForgottenContact;

use Prospecter\Core\Sales\Domain\Model\ContactId;
use Prospecter\Core\Sales\Domain\Model\OpportunityId;
use Prospecter\Core\Sales\Domain\Repository\OpportunityRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class ForgetInterlocutorOfForgottenContactHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private OpportunityRepository $opportunities,
        private Events $events,
    ) {
    }

    public function __invoke(ForgetInterlocutorOfForgottenContact $command): void
    {
        $opportunity = $this->opportunities->find(new AccountId($command->accountId), new OpportunityId($command->opportunityId));

        if (true === $opportunity?->namesAsInterlocutor(new ContactId($command->contactId))) {
            $opportunity->forgetInterlocutor($command->executedAt);
            $this->opportunities->save($opportunity);
            $this->publishWhatHappenedTo($opportunity);
        }
    }
}
