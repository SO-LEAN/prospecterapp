<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

final readonly class PersonName
{
    public ?string $firstName;
    public ?string $lastName;

    public function __construct(?string $firstName = null, ?string $lastName = null)
    {
        $this->firstName = self::tidy($firstName);
        $this->lastName = self::tidy($lastName);
    }

    private static function tidy(?string $part): ?string
    {
        $tidy = trim((string) preg_replace('/\s+/', ' ', (string) $part));

        return '' === $tidy ? null : $tidy;
    }
}
