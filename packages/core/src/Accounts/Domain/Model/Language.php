<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\Accounts\Domain\Exception\LanguageNotOffered;

/** A language is stored and exposed by its ISO 639-1 code, not by its case name as a backed enum would be (ADR 0190). */
enum Language
{
    case French;
    case English;

    /**
     * @throws LanguageNotOffered
     */
    public static function ofCode(string $code): self
    {
        return match ($code) {
            'fr' => self::French,
            'en' => self::English,
            default => throw LanguageNotOffered::of($code),
        };
    }

    public function code(): string
    {
        return match ($this) {
            self::French => 'fr',
            self::English => 'en',
        };
    }
}
