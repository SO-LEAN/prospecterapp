<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Link;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class ReferenceOfAnotherKind extends BusinessRuleViolation
{
    public static function from(KnownSource $source): self
    {
        return self::because(sprintf('A %s page designates %s', $source->value, Designated::Person === $source->designates() ? 'a person' : 'an organization'), 'links', context: ['source' => $source->value, 'designates' => $source->designates()->value]);
    }
}
