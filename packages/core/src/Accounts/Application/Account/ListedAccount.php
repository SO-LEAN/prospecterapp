<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account;

/**
 * An account as a super administrator sees it in the list of the accounts.
 */
final readonly class ListedAccount
{
    public function __construct(
        public string $id,
        public ?string $organizationCorporateName,
    ) {
    }
}
