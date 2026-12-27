<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingPage;

use Prospecter\Core\Booking\Application\PublicLink\PublicBookingPage;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewPublicBookingPageOutput extends OutputPort
{
    public function present(PublicBookingPage $page): void;
}
