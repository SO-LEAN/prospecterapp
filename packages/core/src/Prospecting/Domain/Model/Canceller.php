<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum Canceller: string
{
    case Prospector = 'prospector';
    case Contact = 'contact';
}
