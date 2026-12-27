<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;

final readonly class PersonResemblanceKey implements \Stringable
{
    private function __construct(public string $value)
    {
    }

    /** Null without both names: a last name alone resembles too many people (ADR 0170). */
    #[\NoDiscard]
    public static function of(PersonName $name): ?self
    {
        $firstName = SearchKey::of($name->firstName);
        $lastName = SearchKey::of($name->lastName);

        return null === $firstName || null === $lastName ? null : new self(sprintf('%s#%s', $firstName, $lastName));
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
