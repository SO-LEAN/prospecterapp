<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

enum RecipientStatus: string
{
    case Pending = 'pending';
    case Processed = 'processed';
    case Dismissed = 'dismissed';
    case Erased = 'erased';
}
