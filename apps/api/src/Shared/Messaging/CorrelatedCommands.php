<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

final readonly class CorrelatedCommands implements MiddlewareInterface
{
    public function __construct(private Causation $causation)
    {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        return $this->causation->withinACommand(static fn (): Envelope => $stack->next()->handle($envelope, $stack));
    }
}
