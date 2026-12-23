<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

enum MailImport: string
{
    case Off = 'off';
    case Active = 'active';
    case ToReconnect = 'toReconnect';

    public function isActive(): bool
    {
        return self::Active === $this;
    }
}
