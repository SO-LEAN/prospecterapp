<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\SignUpAgain;

final readonly class SignUpAgain
{
    public function __construct(
        public string $id,
        public ?string $corporateName,
        public ?string $form,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
