<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp;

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
