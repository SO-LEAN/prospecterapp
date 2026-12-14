<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\AcceptASignUp;

/**
 * A super administrator accepts a sign-up: its account opens, and the person who signed up founds it with the given
 * empty profile.
 */
final readonly class AcceptASignUp
{
    public function __construct(
        public string $id,
        public string $founderProfileId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
