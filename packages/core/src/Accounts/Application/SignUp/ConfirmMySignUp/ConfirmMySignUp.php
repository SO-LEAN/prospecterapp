<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ConfirmMySignUp;

final readonly class ConfirmMySignUp
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
