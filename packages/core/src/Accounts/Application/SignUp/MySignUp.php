<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp;

/**
 * My sign-up: my organization's identity, and where my sign-up stands (a `SignUpStatus` value).
 */
final readonly class MySignUp
{
    public function __construct(
        public string $id,
        public ?string $organizationCorporateName,
        public ?string $organizationForm,
        public string $status,
    ) {
    }
}
