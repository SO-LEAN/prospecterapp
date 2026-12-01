<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\DiscardRemovedPicture;

final readonly class DiscardRemovedPicture
{
    /**
     * @param string $picture the picture file's URL in the storage
     */
    public function __construct(
        public string $picture,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
