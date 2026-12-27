<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum FollowUpReason: string
{
    case MissedCall = 'missedCall';
    case Quiet = 'quiet';
}
