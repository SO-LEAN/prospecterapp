<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\SignUpMyOrganization;

final readonly class SignUpMyOrganization
{
    public function __construct(
        public string $id,
        public string $accountId,
        public ?string $corporateName,
        public ?string $form,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
