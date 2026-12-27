<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

/**
 * The delivery asks for the commands first, so that the worker runs each in its own transaction (ADR 0243).
 */
interface Reaction
{
    /**
     * @return list<CommandToSend>
     */
    public function commandsFor(object $event): array;

    public function send(CommandToSend $command): void;
}
