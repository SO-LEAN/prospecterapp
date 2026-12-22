<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

enum RecipientOutcome
{
    case Done;
    case Missed;
}
