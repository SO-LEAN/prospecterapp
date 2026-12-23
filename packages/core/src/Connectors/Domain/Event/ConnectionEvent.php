<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The member is the subject, because a member has one connection per provider (ADR 0120).
 */
abstract readonly class ConnectionEvent extends DomainEvent
{
    public function subject(): MemberId
    {
        return $this->by;
    }
}
