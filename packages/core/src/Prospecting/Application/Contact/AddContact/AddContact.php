<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\AddContact;

use Prospecter\Core\SharedKernel\Application\Handler\Addition;

final readonly class AddContact implements Addition
{
    public function __construct(
        public string $prospectorId,
        public string $id,
        public string $personId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
