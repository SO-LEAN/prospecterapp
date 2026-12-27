<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\RecordOrganizationFacts;

use Prospecter\Core\Reporting\Application\FactRecorder;
use Prospecter\Core\Reporting\Domain\Model\OrganizationFact;
use Prospecter\Core\Reporting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class RecordOrganizationFactsHandler implements CommandHandler
{
    public function __construct(private FactRecorder $recorder)
    {
    }

    public function __invoke(RecordOrganizationFacts $command): void
    {
        $this->recorder->record(OrganizationFact::locatedIn(new AccountId($command->accountId), new OrganizationId($command->organizationId), $command->revision, $command->present, $command->located, $command->municipalityCode, $command->country));
    }
}
