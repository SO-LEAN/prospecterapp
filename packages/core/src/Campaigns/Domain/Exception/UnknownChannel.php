<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class UnknownChannel extends BusinessRuleViolation
{
    public static function named(string $name): self
    {
        return self::because('A campaign\'s channel must be e-mail, call, SMS or LinkedIn', 'channel', context: ['channel' => $name]);
    }
}
