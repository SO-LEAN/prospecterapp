<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class CampaignNameTooLong extends BusinessRuleViolation
{
    public static function longerThan(int $max): self
    {
        return self::because(sprintf('A campaign name can have at most %d characters', $max), 'name', context: ['max' => (string) $max]);
    }
}
