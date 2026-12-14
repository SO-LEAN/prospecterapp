<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\FreezeASignUp;

/**
 * A super administrator freezes a sign-up: no account opens, and the sign-up stays to validate, to accept or refuse
 * later.
 */
final readonly class FreezeASignUp
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
