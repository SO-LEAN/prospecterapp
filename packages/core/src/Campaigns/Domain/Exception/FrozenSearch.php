<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class FrozenSearch extends BusinessRuleViolation
{
    public static function unchanged(): self
    {
        return self::because('A frozen campaign\'s search can no longer change', 'tags');
    }
}
