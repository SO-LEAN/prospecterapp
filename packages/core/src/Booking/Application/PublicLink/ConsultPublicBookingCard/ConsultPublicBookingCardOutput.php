<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingCard;

use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ConsultPublicBookingCardOutput extends OutputPort
{
    public function present(PublicBookingCard $card): void;
}
