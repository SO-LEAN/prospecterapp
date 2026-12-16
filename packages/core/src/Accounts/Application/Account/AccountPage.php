<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account;

/**
 * A slice of the accounts, the newest first.
 */
final readonly class AccountPage
{
    /**
     * @param list<ListedAccount> $accounts
     * @param string|null         $next     the next slice's cursor, null when this one is the last
     */
    public function __construct(
        public array $accounts,
        public ?string $next,
    ) {
    }
}
