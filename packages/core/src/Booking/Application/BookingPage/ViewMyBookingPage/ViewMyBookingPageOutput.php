<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\BookingPage\ViewMyBookingPage;

use Prospecter\Core\Booking\Application\BookingPage\MyBookingPage;
use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMyBookingPageOutput extends OutputPort
{
    public function present(MyBookingPage $page): void;
}
