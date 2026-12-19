<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\ChangeTitle;

/**
 * Logs a contact's title, which tells how to address them, or logs that it is unknown (x).
 */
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
