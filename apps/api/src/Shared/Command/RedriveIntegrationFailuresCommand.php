<?php

declare(strict_types=1);

namespace App\Shared\Command;

use App\Shared\Messaging\FailedInvocation;
use App\Shared\Messaging\IntegrationFailures;
use App\Shared\Messaging\IntegrationWorker;
use App\Shared\Messaging\Invocation;
use App\Shared\Messaging\UnreadableEvent;
use App\Shared\Typed;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * An event delivered twice is applied once: the inbox keeps an event for 15 days, longer than the queue's 14 days
 * (ADR 0101).
 */
#[AsCommand(name: 'app:integration:redrive', description: 'Give the failure queue\'s events to the worker again')]
final readonly class RedriveIntegrationFailuresCommand
{
    public function __construct(private IntegrationFailures $failures, private IntegrationWorker $worker)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $redriven = 0;
        $whyLeft = [];

        foreach ($this->waitingFailures() as $failed) {
            $whyNotRedriven = self::whyNotRedriven($failed);
            if (null !== $whyNotRedriven) {
                $whyLeft[] = $whyNotRedriven;
                continue;
            }
            $this->redrive($failed);
            $io->text(sprintf('The message %s (%s): given to the worker again', $failed->id, $failed->reason));
            ++$redriven;
        }

        foreach ($whyLeft as $warning) {
            $io->warning($warning);
        }

        $io->success(sprintf('Gave the worker again %d events of the failures.', $redriven));

        return [] === $whyLeft ? Command::SUCCESS : Command::FAILURE;
    }

    private static function whyNotRedriven(FailedInvocation $failed): ?string
    {
        if (null === $failed->invocation) {
            return sprintf('The message %s keeps no invocation of the worker (%s): left in the queue', $failed->id, $failed->reason);
        }

        try {
            Invocation::of($failed->invocation);
        } catch (UnreadableEvent $unreadable) {
            return sprintf('The message %s keeps an event the worker cannot read (%s): left in the queue', $failed->id, $unreadable->getMessage());
        }

        return null;
    }

    /**
     * It reads every waiting message before it gives any again: the worker keeps a refused event again in the same queue, under a new message,
     * which this redrive must not read.
     *
     * @return list<FailedInvocation>
     */
    private function waitingFailures(): array
    {
        $waiting = [];
        while ([] !== $received = $this->failures->next()) {
            array_push($waiting, ...$received);
        }

        return $waiting;
    }

    private function redrive(FailedInvocation $failed): void
    {
        $this->worker->invoke(Typed::document($failed->invocation));
        $this->failures->forget($failed);
    }
}
