<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Event;

use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

abstract readonly class BookingPageEvent extends DomainEvent
{
    public function subject(): MemberId
    {
        return $this->by;
    }
}
