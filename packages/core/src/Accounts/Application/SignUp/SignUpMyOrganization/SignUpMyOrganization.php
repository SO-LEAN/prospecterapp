<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\SignUp\SignUpMyOrganization;

/**
 * A person signs their organization up alone. Once accepted, the sign-up opens the account under the given id.
 */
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
