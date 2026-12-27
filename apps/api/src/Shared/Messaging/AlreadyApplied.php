<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use App\Shared\Persistence\ConditionFailed;

final class AlreadyApplied extends \RuntimeException
{
    public static function by(string $subscription, string $inboxKey, ConditionFailed $cancelled): self
    {
        return new self(sprintf('The subscription %s applied the event %s already', $subscription, $inboxKey), previous: $cancelled);
    }
}
