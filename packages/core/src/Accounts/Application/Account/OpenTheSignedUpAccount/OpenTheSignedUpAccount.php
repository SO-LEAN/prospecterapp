<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\OpenTheSignedUpAccount;

/**
 * Opens the account of an accepted sign-up, with the organization's identity the sign-up gave. The person who signed
 * up founds it under the sign-up's id, so that they sign in with the password they chose.
 */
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
