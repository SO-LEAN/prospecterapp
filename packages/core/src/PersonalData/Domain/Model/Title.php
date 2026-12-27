<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

use Prospecter\Core\PersonalData\Domain\Exception\InvalidTitle;

enum Title: string
{
    case Ms = 'ms';
    case Mr = 'mr';
    case X = 'x';

    /**
     * @throws InvalidTitle
     */
    public static function of(string $value): self
    {
        return self::tryFrom($value) ?? throw InvalidTitle::of($value);
    }
}
