<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Account\AccountPage;
use Prospecter\Core\Accounts\Application\Account\ListedAccount;
use Prospecter\Core\Accounts\Application\Port\ListedAccountRetriever;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the accounts in the `ACCOUNT#<id>` / `ACCOUNT` items that `DynamoAccountRepository` writes, as `GSI1` lists
 * them under `ACCOUNTS`, the newest first. It does not restore the accounts (ADR 0088).
 */
final readonly class DynamoListedAccountRetriever implements ListedAccountRetriever
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    public function sliceOf(?string $after, int $max): AccountPage
    {
        $items = $this->accountsTable->query(AccountsKeys::ALL_ACCOUNTS, Table::BY_GSI1, $after, $max + 1);
        $slice = Documents::slice(array_map(self::listed(...), $items), $max, static fn (ListedAccount $account): string => $account->id);

        return new AccountPage($slice->content, $slice->next);
    }

    /**
     * @param array<string, mixed> $item
     */
    private static function listed(array $item): ListedAccount
    {
        $account = Typed::document($item['account']);

        return new ListedAccount(Typed::string($account['id']), Documents::legalIdentityOf($account['legalIdentity'])->corporateName);
    }
}
