<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

enum ConnectionState: string
{
    case Connected = 'connected';
    case ToReconnect = 'toReconnect';
}
