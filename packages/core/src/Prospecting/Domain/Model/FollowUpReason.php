<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * Why an organization is to follow up.
 */
enum FollowUpReason: string
{
    case MissedCall = 'missedCall';
    case Quiet = 'quiet';
}
