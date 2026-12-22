<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

use Prospecter\Core\Campaigns\Domain\Rule\GeographicTags;

final readonly class Locality
{
    public function __construct(
        public ?string $municipalityCode,
        public ?string $country,
    ) {
    }

    public static function unknown(): self
    {
        return new self(null, null);
    }

    /**
     * @param array{municipalityCode: ?string, country: ?string}|null $locality
     */
    public static function read(?array $locality): self
    {
        return null === $locality ? self::unknown() : new self($locality['municipalityCode'], $locality['country']);
    }

    /**
     * @return list<Tag>
     */
    #[\NoDiscard]
    public function geographicTags(): array
    {
        return GeographicTags::of($this);
    }
}
