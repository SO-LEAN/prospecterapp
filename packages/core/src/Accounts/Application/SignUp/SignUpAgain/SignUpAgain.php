<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\SignUpAgain;

/**
 * The person whose sign-up was refused signs their organization up again, under the same sign-up. It waits for their
 * email's confirmation once more.
 */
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
