<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Event;

use Prospecter\Core\Booking\Domain\Model\AppointmentId;
use Prospecter\Core\SharedKernel\Domain\Event\DomainEvent;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * @extends DomainEvent<null>
 */
final readonly class AppointmentForgotten extends DomainEvent
{
    public function __construct(AccountId $accountId, public AppointmentId $appointmentId, \DateTimeImmutable $occurredAt)
    {
        parent::__construct($accountId, null, $occurredAt);
    }

    public function subject(): AppointmentId
    {
        return $this->appointmentId;
    }
}
