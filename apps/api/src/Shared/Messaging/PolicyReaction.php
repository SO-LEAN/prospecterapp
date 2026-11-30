<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * The one adapter of the policies (ADR 0203): it gives the event to the policy, then sends each command the policy
 * returns to the command bus, through the command handlers' decorators. A policy that changes several aggregates
 * returns one command per aggregate, keyed by the aggregate's identity (ADR 0243). A failure comes back as the handler
 * threw it, so that the worker sorts it: it applies a conflict again, keeps a refusal among the failures, and throws
 * the rest.
 */
final readonly class PolicyReaction implements Reaction
{
    public function __construct(private Policy $policy, private MessageBusInterface $commandBus)
    {
    }

    public function commandsFor(object $event): array
    {
        $returned = $this->policy->__invoke($event);

        return match (true) {
            null === $returned => [],
            is_array($returned) => $this->perAggregate($returned),
            default => [new CommandToSend($returned)],
        };
    }

    /**
     * A list would key the inbox items by position: the commands must be keyed by their aggregate's identity.
     *
     * @param array<int|string, object> $commands
     *
     * @return list<CommandToSend>
     */
    private function perAggregate(array $commands): array
    {
        if ([] !== $commands && array_is_list($commands)) {
            throw new \LogicException(sprintf('%s returns a list: it keys each command by the identity of the aggregate it changes', $this->policy::class));
        }

        return array_map(static fn (object $command, int|string $aggregateId): CommandToSend => new CommandToSend($command, (string) $aggregateId), array_values($commands), array_keys($commands));
    }

    public function send(CommandToSend $command): void
    {
        try {
            $this->commandBus->dispatch($command->command);
        } catch (HandlerFailedException $failure) {
            throw $failure->getPrevious() ?? $failure;
        }
    }
}
