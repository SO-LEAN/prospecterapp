<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\OpenTheSignedUpAccount;

/** The founder signs in under the sign-up's id, with the password they chose. */
final readonly class OpenTheSignedUpAccount
{
    public function __construct(
        public string $signUpId,
        public string $accountId,
        public string $founderProfileId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
