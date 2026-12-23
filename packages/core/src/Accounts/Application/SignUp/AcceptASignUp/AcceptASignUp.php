<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\AcceptASignUp;

final readonly class AcceptASignUp
{
    public function __construct(
        public string $id,
        public string $founderProfileId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
