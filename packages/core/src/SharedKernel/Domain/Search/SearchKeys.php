<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Search;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;

/**
 * ADR 0071, 0149.
 */
final readonly class SearchKeys
{
    public ?SearchKey $name;
    public ?SearchKey $email;
    public ?SearchKey $firstName;
    public ?SearchKey $city;

    public function __construct(?string $name, ?Email $email, ?string $firstName = null, ?string $city = null)
    {
        $this->name = SearchKey::of($name);
        $this->email = SearchKey::of($email?->value);
        $this->firstName = SearchKey::of($firstName);
        $this->city = SearchKey::of($city);
    }

    public function areFoundBy(?SearchKey $search): bool
    {
        return null === $search || array_any(
            [$this->name, $this->email, $this->firstName, $this->city],
            static fn (?SearchKey $key): bool => true === $key?->beginsWith($search),
        );
    }
}
