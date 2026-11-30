<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

/**
 * What a subscription does with an event it listens to: its policy's commands, sent to the command bus
 * (PolicyReaction). The delivery asks for the commands first, then sends each one, so that the worker runs each in
 * its own transaction (ADR 0243).
 */
interface Reaction
{
    /**
     * @return list<CommandToSend>
     */
    public function commandsFor(object $event): array;

    public function send(CommandToSend $command): void;
}
