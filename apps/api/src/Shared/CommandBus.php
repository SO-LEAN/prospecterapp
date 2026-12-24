<?php

declare(strict_types=1);

namespace App\Shared;

use App\Shared\Persistence\ConditionFailed;
use App\Shared\Persistence\DynamoUnitOfWork;
use App\Shared\Persistence\RevisionRead;
use Prospecter\Core\SharedKernel\Application\Exception\UseCaseRefused;
use Prospecter\Core\SharedKernel\Application\Handler\Addition;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * A core refusal is thrown back unchanged, so that the API translates it like any other. A transaction cancels an
 * addition whose data changed since it was read: the addition then runs again on the new data (ADR 0181). A command
 * given the revision its client read applies to that revision only (ADR 0187).
 */
final readonly class CommandBus
{
    private const int REPLAYS_OF_AN_ADDITION = 3;
    private const int LONGEST_WAIT_BEFORE_A_REPLAY_IN_MS = 100;

    public function __construct(private MessageBusInterface $commandBus, private ClockInterface $clock, private DynamoUnitOfWork $unitOfWork)
    {
    }

    public function dispatch(object $command, ?RevisionRead $read = null): void
    {
        if (null === $read) {
            $this->dispatchReplayingAnAddition($command);

            return;
        }

        $this->unitOfWork->holdTo($read);

        try {
            $this->dispatchReplayingAnAddition($command);
        } finally {
            $this->unitOfWork->release();
        }
    }

    private function dispatchReplayingAnAddition(object $command): void
    {
        for ($replay = 1;; ++$replay) {
            try {
                $this->dispatchOnce($command);

                return;
            } catch (ConditionFailed $conflict) {
                if (!$command instanceof Addition || $replay > self::REPLAYS_OF_AN_ADDITION) {
                    throw UseCaseRefused::because($conflict->asRefusal());
                }

                $this->clock->sleep(random_int(1, self::LONGEST_WAIT_BEFORE_A_REPLAY_IN_MS) / 1000);
            }
        }
    }

    private function dispatchOnce(object $command): void
    {
        try {
            $this->commandBus->dispatch($command);
        } catch (HandlerFailedException $failure) {
            throw $failure->getPrevious() ?? $failure;
        }
    }
}
