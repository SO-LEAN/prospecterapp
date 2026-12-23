<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\FreezeASignUp;

final readonly class FreezeASignUp
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
