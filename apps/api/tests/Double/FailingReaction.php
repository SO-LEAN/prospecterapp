<?php

declare(strict_types=1);

namespace Tests\App\Double;

use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;

/**
 * The work of a reaction to written observations, the command of the tests' subscriptions
 * (`prospecting-failing-reaction`, FailingReactionPolicy; `prospecting-failing-reactions`, FailingReactionsPolicy).
 * It throws once a test asks it to, the times it says or until it stops, for every organization or for one; it does
 * nothing otherwise. It counts its calls, in all and by organization.
 */
final class FailingReaction implements CommandHandler
{
    private ?\Throwable $failure = null;
    private int $failuresLeft = 0;
    /** @var array<string, array{\Throwable, int}> each organization's failure, with the times it is left to throw */
    private array $failuresFor = [];
    public private(set) int $calls = 0;
    /** @var array<string, int> */
    public private(set) array $callsFor = [];

    public function failWith(\Throwable $failure, int $times = \PHP_INT_MAX): void
    {
        $this->failure = $failure;
        $this->failuresLeft = $times;
    }

    public function failFor(string $organizationId, \Throwable $failure, int $times = \PHP_INT_MAX): void
    {
        $this->failuresFor[$organizationId] = [$failure, $times];
    }

    public function stopFailing(): void
    {
        $this->failure = null;
        $this->failuresFor = [];
    }

    public function __invoke(ReactToWrittenObservations $command): void
    {
        ++$this->calls;
        $this->callsFor[$command->organizationId] = ($this->callsFor[$command->organizationId] ?? 0) + 1;

        if (null !== $this->failure && $this->failuresLeft-- > 0) {
            throw $this->failure;
        }

        $this->failForTheOrganization($command->organizationId);
    }

    private function failForTheOrganization(string $organizationId): void
    {
        [$failure, $left] = $this->failuresFor[$organizationId] ?? [null, 0];

        if (null !== $failure && $left > 0) {
            $this->failuresFor[$organizationId] = [$failure, $left - 1];

            throw $failure;
        }
    }
}
