<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\ForgetContact;

final readonly class ForgetContact
{
    public function __construct(
        public string $readerId,
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
