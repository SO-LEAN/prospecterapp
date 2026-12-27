<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ViewOrganization;

final readonly class ViewOrganization
{
    /**
     * @param \DateTimeImmutable $asOf on the reader's clock
     */
    public function __construct(
        public string $id,
        public \DateTimeImmutable $asOf,
    ) {
    }
}
