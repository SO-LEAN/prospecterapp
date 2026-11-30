<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance;

use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The work of another context's reaction to an account's opening, for one organization: it prospects it, then throws
 * when it is the organization it fails for.
 */
final readonly class ProspectOnTheOpeningHandler implements CommandHandler
{
    public function __construct(private OrganizationRepository $organizations, private string $failingFor)
    {
    }

    public function __invoke(ProspectOnTheOpening $command): void
    {
        $founder = new Gesture(new AccountId($command->accountId), new MemberId($command->founderId), $command->executedAt);
        $this->organizations->save(Organization::prospectedBy($founder, new OrganizationId($command->organizationId), new StartingPoint(new LegalIdentity($command->name), new ContactDetails())));

        if ($command->name === $this->failingFor) {
            throw new \RuntimeException('The reaction failed');
        }
    }
}
