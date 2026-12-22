<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\RecordContactFacts;

use Prospecter\Core\Campaigns\Application\Tagging\FactRecorder;
use Prospecter\Core\Campaigns\Domain\Model\ContactFact;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\Reach;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class RecordContactFactsHandler implements CommandHandler
{
    public function __construct(private FactRecorder $recorder)
    {
    }

    public function __invoke(RecordContactFacts $command): void
    {
        $this->recorder->record(new ContactFact(
            new AccountId($command->accountId),
            new ContactId($command->contactId),
            $command->revision,
            $command->present,
            new Reach($command->hasEmail, $command->hasPhone, $command->hasMobile, $command->hasLinkedIn),
        ));
    }
}
