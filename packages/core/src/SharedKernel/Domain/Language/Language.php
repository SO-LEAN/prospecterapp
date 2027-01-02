<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Language;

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

    /**
     * A member who chose no language reads French.
     *
     * @throws LanguageNotOffered
     */
    public static function ofChoice(?string $code): self
    {
        return null === $code ? self::French : self::ofCode($code);
    }

    public function code(): string
    {
        return match ($this) {
            self::French => 'fr',
            self::English => 'en',
        };
    }
}
