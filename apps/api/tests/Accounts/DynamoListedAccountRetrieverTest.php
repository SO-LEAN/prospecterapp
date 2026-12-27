<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use Prospecter\Core\Accounts\Application\Account\ListedAccount;
use Prospecter\Core\Accounts\Application\Port\ListedAccountRetriever;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Repository\AccountRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\App\Base\ApiTestCase;

/**
 * The accounts as a super administrator lists them, read in `GSI1` of the items `DynamoAccountRepository` writes,
 * newest first by slice, with their corporate name.
 */
class DynamoListedAccountRetrieverTest extends ApiTestCase
{
    public function testTheAccountsComeBySliceNewestFirstWithTheirCorporateName(): void
    {
        $accounts = array_map($this->opened(...), ['ACME', 'Globex', 'Initech']);
        $afterThem = self::newIdentity();

        $first = $this->retriever()->sliceOf($afterThem, 2);
        $next = $this->retriever()->sliceOf($first->next, 1);

        $this->assertEquals([new ListedAccount($accounts[2]->id()->value, 'Initech'), new ListedAccount($accounts[1]->id()->value, 'Globex')], $first->accounts);
        $this->assertSame($accounts[1]->id()->value, $first->next);
        $this->assertEquals([new ListedAccount($accounts[0]->id()->value, 'ACME')], $next->accounts);
    }

    private function opened(string $name): Account
    {
        $account = Account::open(new AccountId(self::newIdentity()), new LegalIdentity($name), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(AccountRepository::class)->save($account);

        return $account;
    }

    private function retriever(): ListedAccountRetriever
    {
        return self::service(ListedAccountRetriever::class);
    }
}
