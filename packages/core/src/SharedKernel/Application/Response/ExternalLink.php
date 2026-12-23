<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Response;

use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;

final readonly class ExternalLink
{
    public function __construct(
        public string $source,
        public string $identifier,
        public string $address,
    ) {
    }

    public static function masked(string $stars): self
    {
        return new self($stars, $stars, $stars);
    }

    /**
     * @return list<self>
     */
    public static function allOf(ExternalReferences $references): array
    {
        return array_map(static fn (ExternalReference $reference): self => new self($reference->source, $reference->identifier, $reference->address), $references->all());
    }
}
