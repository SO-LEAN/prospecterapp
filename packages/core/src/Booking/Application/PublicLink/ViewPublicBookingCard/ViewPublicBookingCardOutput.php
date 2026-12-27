<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingCard;

use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewPublicBookingCardOutput extends OutputPort
{
    public function present(PublicBookingCard $card): void;
}
