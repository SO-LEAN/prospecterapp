<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

enum SyncState: string
{
    case Pending = 'pending';
    case Synced = 'synced';
    case Failed = 'failed';
}
