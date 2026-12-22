<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class CampaignWithoutRecipient extends BusinessRuleViolation
{
    public static function left(): self
    {
        return self::because('A campaign needs at least one recipient');
    }
}
