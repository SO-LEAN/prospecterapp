<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\Prospecting\Domain\Rule\LegalForms;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

final readonly class CorporateNameKey implements \Stringable
{
    private function __construct(public string $value)
    {
    }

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
