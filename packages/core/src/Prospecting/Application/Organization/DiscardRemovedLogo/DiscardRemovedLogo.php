<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\DiscardRemovedLogo;

final readonly class DiscardRemovedLogo
{
    /**
     * @param string $logo the file's URL in the storage
     */
    public function __construct(
        public string $logo,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
