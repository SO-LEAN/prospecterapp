<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class PlatformsChanged extends DomainEvent
{
    public function subject(): MemberId
    {
        return $this->by;
    }
}
