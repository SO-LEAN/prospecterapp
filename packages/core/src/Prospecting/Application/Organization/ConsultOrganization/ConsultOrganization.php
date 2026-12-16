<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ConsultOrganization;

/**
 * `asOf` is the moment of reading, on the reader's clock: the organization's temperature cools down with it.
 */
final readonly class ConsultOrganization
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $asOf,
    ) {
    }
}
