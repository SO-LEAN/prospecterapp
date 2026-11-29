<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\PublishUnattachedContactErased;

use Prospecter\Core\Prospecting\Contract\Event as Published;
use Prospecter\Core\Prospecting\Domain\Event\UnattachedContactErased;
use Prospecter\Core\SharedKernel\Application\Handler\EventHandler;
use Prospecter\Core\SharedKernel\Application\Port\Events;

/**
 * Tells the other contexts in the published language that a contact nobody attached was erased (ADR 0046, 0146).
 */
final readonly class PublishUnattachedContactErasedHandler implements EventHandler
{
    public function __construct(private Events $events)
    {
    }

    public function __invoke(UnattachedContactErased $event): void
    {
        $this->events->publish(new Published\UnattachedContactErased((string) $event->accountId, (string) $event->by, (string) $event->contact, $event->occurredAt));
    }
}
