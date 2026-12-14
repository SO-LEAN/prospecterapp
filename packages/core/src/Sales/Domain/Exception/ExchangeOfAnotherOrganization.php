<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Exception;

use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class ExchangeOfAnotherOrganization extends BusinessRuleViolation
{
    public static function refused(ExchangeId $exchange): self
    {
        return self::because('The exchange is not kept for an organization the opportunity involves', 'exchangeId', context: ['exchange' => $exchange->value]);
    }
}
