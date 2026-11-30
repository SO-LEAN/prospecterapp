<?php

declare(strict_types=1);

namespace Tests\App\Double;

use Prospecter\Core\Prospecting\Domain\Event\ObservationsWritten;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * The policy of a subscription of the tests (`prospecting-failing-reactions`): written observations send one command
 * per organization they concern, as the tests set them (ConcernedOrganizations), keyed by the organization. Each
 * command's handler fails when a test asks it to (FailingReaction).
 */
final readonly class FailingReactionsPolicy implements Policy
{
    public function __construct(private ConcernedOrganizations $concerned)
    {
    }

    /**
     * @return array<string, ReactToWrittenObservations>
     */
    public function __invoke(ObservationsWritten $event): array
    {
        $commands = [];

        foreach ($this->concerned->ids() as $organizationId) {
            $commands[$organizationId] = new ReactToWrittenObservations($organizationId, $event->occurredAt);
        }

        return $commands;
    }
}
