<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Rule;

use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;

final class Masking
{
    /** A fixed number of stars: a name's or an address's length does not leak (ADR 0031). */
    private const string STARS = '***';

    #[\NoDiscard]
    public static function name(?string $name): ?string
    {
        if (null === $name || '' === $name) {
            return $name;
        }

        return mb_strlen($name) <= 2 ? self::STARS : mb_substr($name, 0, 1).self::STARS.mb_substr($name, -1);
    }

    #[\NoDiscard]
    public static function jobTitle(?string $jobTitle): ?string
    {
        return self::name($jobTitle);
    }

    #[\NoDiscard]
    public static function email(?string $email): ?string
    {
        return null === $email ? null : mb_substr($email, 0, 1).self::STARS.'@'.self::STARS;
    }

    /**
     * Neither the links' number nor their sources leak (ADR 0031).
     *
     * @return list<string>
     */
    #[\NoDiscard]
    public static function references(ExternalReferences $references): array
    {
        return [] === $references->all() ? [] : [self::STARS];
    }

    #[\NoDiscard]
    public static function phoneNumber(?PhoneNumber $phoneNumber): ?string
    {
        return null === $phoneNumber ? null : self::STARS.self::STARS.mb_substr($phoneNumber->value, -2);
    }
}
