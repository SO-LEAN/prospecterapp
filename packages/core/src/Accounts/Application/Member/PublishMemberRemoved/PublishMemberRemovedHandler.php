<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\PublishMemberRemoved;

use Prospecter\Core\Accounts\Contract\Event as Published;
use Prospecter\Core\Accounts\Domain\Event\MemberRemoved;
use Prospecter\Core\SharedKernel\Application\Handler\EventHandler;
use Prospecter\Core\SharedKernel\Application\Port\Events;

final readonly class PublishMemberRemovedHandler implements EventHandler
{
    public function __construct(private Events $events)
    {
    }

    public function __invoke(MemberRemoved $event): void
    {
        $this->events->publish(new Published\MemberRemoved(
            (string) $event->accountId,
            (string) $event->by,
            (string) $event->memberId,
            $event->occurredAt,
        ));
    }
}
