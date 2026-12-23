<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Policy;

use Prospecter\Core\Booking\Contract\Event\SlotBooked;
use Prospecter\Core\PersonalData\Application\Identification\IdentifyBooker\IdentifyBooker;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class IdentifyBookerPolicy implements Policy
{
    public function __invoke(SlotBooked $event): IdentifyBooker
    {
        return new IdentifyBooker(
            appointmentId: $event->appointmentId,
            accountId: $event->accountId,
            hostId: $event->hostId,
            bookerId: $event->bookerId,
            executedAt: $event->occurredAt,
        );
    }
}
