<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum Direction: string
{
    case Inbound = 'inbound';
    case Outbound = 'outbound';
}
