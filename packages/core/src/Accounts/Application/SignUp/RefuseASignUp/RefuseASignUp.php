<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\RefuseASignUp;

final readonly class RefuseASignUp
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
