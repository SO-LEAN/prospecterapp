<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

enum Channel: string
{
    case Call = 'call';
    case VideoCall = 'videoCall';
}
