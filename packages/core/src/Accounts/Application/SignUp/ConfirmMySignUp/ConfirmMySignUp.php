<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\ConfirmMySignUp;

/**
 * The person who signed up confirmed their email: their sign-up now waits for its validation.
 */
final readonly class ConfirmMySignUp
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
