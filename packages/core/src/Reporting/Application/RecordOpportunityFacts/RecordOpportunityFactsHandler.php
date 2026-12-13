<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\RecordOpportunityFacts;

use Prospecter\Core\Reporting\Application\FactRecorder;
use Prospecter\Core\Reporting\Domain\Model\OpportunityFact;
use Prospecter\Core\Reporting\Domain\Model\OpportunityId;
use Prospecter\Core\Reporting\Domain\Model\StagePassage;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Counts an account's opportunities, their outcomes, loss reasons and the time spent in each stage, from the facts
 * that Sales publishes (ADR 0099).
 */
final readonly class RecordOpportunityFactsHandler implements CommandHandler
{
    public function __construct(private FactRecorder $recorder)
    {
    }

    public function __invoke(RecordOpportunityFacts $command): void
    {
        $this->recorder->record(new OpportunityFact(
            new AccountId($command->accountId),
            new OpportunityId($command->opportunityId),
            $command->revision,
            $command->present,
            StagePassage::through($command->stages, $command->stagesEnteredAt, $command->closedAt),
            $command->outcome,
            $command->lossReason,
        ));
    }
}
