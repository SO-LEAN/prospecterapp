<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Search;

/**
 * "de La Fontaine" begins with "De la FO" (ADR 0071).
 */
final readonly class SearchKey implements \Stringable
{
    private const string IGNORED_BY_THE_SEARCH = '/[^\p{L}\p{N}]+/u';

    private function __construct(public string $value)
    {
    }

    #[\NoDiscard]
    public static function of(?string $text): ?self
    {
        $value = (string) $text
            |> mb_strtolower(...)
            |> Decomposed::of(...)
            |> (static fn (string $decomposed): string => (string) preg_replace(self::IGNORED_BY_THE_SEARCH, '', $decomposed));

        return '' === $value ? null : new self($value);
    }

    public function beginsWith(self $search): bool
    {
        return str_starts_with($this->value, $search->value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
