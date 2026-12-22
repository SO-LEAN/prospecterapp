<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class UnknownMessageMode extends BusinessRuleViolation
{
    public static function named(string $name): self
    {
        return self::because('An AI can only send the message as is or adapted', 'messageMode', context: ['messageMode' => $name]);
    }
}
