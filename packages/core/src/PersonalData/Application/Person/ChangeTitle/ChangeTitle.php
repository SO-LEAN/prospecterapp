<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\ChangeTitle;

final readonly class ChangeTitle
{
    public function __construct(
        public string $readerId,
        public string $id,
        public string $title,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
