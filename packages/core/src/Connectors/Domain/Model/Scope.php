<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

enum Scope: string
{
    case Calendar = 'calendar';
    case Mailbox = 'mailbox';
}
