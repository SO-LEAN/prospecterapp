<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ForgetContactToAttach;

final readonly class ForgetContactToAttach
{
    public function __construct(
        public string $accountId,
        public string $memberId,
        public string $personId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
