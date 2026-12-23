<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

enum Channel: string
{
    case Call = 'call';
    case Meeting = 'meeting';
    case VideoCall = 'videoCall';
}
