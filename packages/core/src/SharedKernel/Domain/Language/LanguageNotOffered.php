<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Language;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class LanguageNotOffered extends BusinessRuleViolation
{
    public static function of(string $code): self
    {
        return self::because('Prospecter speaks French (fr) or English (en)', 'language', context: ['language' => $code]);
    }
}
