<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Application\Account\AccountPage;
use Prospecter\Core\Accounts\Application\Account\ListedAccount;
use Prospecter\Core\Accounts\Application\Port\ListedAccountRetriever;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKeys;

/**
 * Reads the accounts that the in-memory repository saved, the newest first, as the adapter reads the table's items.
 */
final readonly class InMemoryListedAccountRetriever implements ListedAccountRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function sliceOf(?string $after, int $max): AccountPage
    {
        $slice = NewestFirst::slice($this->database->accounts(), static fn (Account $account): string => (string) $account->id(), static fn (): SearchKeys => new SearchKeys(null, null), null, $after, $max);

        return new AccountPage(array_map(self::listed(...), $slice->content), $slice->next);
    }

    private static function listed(Account $account): ListedAccount
    {
        return new ListedAccount((string) $account->id(), StateOf::the($account)->object('legalIdentity', LegalIdentity::class)->corporateName);
    }
}
