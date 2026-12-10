<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Exception;

use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class ExchangeWithoutOrganization extends BusinessRuleViolation
{
    public static function refused(ExchangeId $exchange): self
    {
        return self::because('An exchange no organization keeps cannot open an opportunity', 'exchangeId', context: ['exchange' => $exchange->value]);
    }
}
