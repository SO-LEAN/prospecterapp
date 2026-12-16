<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Resource\AccountListLinksResource;
use App\Accounts\Resource\AccountListResource;
use App\Accounts\Resource\ListedAccountResource;
use App\Shared\Links;
use Prospecter\Core\Accounts\Application\Account\AccountPage;
use Prospecter\Core\Accounts\Application\Account\ListedAccount;
use Prospecter\Core\Accounts\Application\Account\ListTheAccounts\ListTheAccountsOutput;

/**
 * Presents a slice of the accounts, and the link to the next slice. The presenter is an object of the call (ADR 0085).
 */
final class AccountListPresenter implements ListTheAccountsOutput
{
    public private(set) AccountListResource $resource;

    public function __construct(private readonly Links $routes)
    {
    }

    public function present(AccountPage $page): void
    {
        $this->resource = new AccountListResource(
            array_map(static fn (ListedAccount $account): ListedAccountResource => new ListedAccountResource($account->id, $account->organizationCorporateName), $page->accounts),
            new AccountListLinksResource(
                $this->routes->to('api_accounts_list'),
                null === $page->next ? null : $this->routes->to('api_accounts_list', ['after' => $page->next]),
            ),
        );
    }
}
