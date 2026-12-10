<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\Prospecting\Domain\Rule\LegalForms;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

/**
 * What two names of the same organization share: the name without case, accents, punctuation, spaces or legal form.
 */
final readonly class CorporateNameKey implements \Stringable
{
    private function __construct(public string $value)
    {
    }

    /**
     * A word of the name that is a legal form's acronym, ignoring its case and dots, does not count, wherever it
     * stands. Null when the name holds nothing but its legal form, because there is nothing to compare.
     */
    #[\NoDiscard]
    public static function of(?string $corporateName): ?self
    {
        $words = self::keysOf(preg_split('/\s+/u', (string) $corporateName) ?: []);
        $name = implode('', array_diff($words, self::keysOf(LegalForms::acronyms())));

        return '' === $name ? null : new self($name);
    }

    /**
     * @param list<string> $words
     *
     * @return list<string>
     */
    private static function keysOf(array $words): array
    {
        return array_map(static fn (string $word): string => (string) SearchKey::of($word), $words);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
