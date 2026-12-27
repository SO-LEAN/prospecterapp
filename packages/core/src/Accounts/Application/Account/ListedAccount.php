<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account;

final readonly class ListedAccount
{
    public function __construct(
        public string $id,
        public ?string $organizationCorporateName,
    ) {
    }
}
