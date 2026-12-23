<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum OpportunityState: string
{
    case Open = 'open';
    case Won = 'won';
    case Lost = 'lost';
    case Erased = 'erased';
}
