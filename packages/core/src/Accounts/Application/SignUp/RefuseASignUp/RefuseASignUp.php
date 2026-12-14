<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\RefuseASignUp;

/**
 * A super administrator refuses a sign-up: no account opens, and the sign-up stays apart, among the refused ones.
 */
final readonly class RefuseASignUp
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
