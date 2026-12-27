<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Demo\DemoData;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Repository\AccountRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * The super administrator lists the accounts, to attach a sign-up to one of them.
 */
#[Group('api')]
class AccountListApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testTheSuperAdministratorListsTheAccountsWithTheirCorporateName(): void
    {
        $this->login($this->aSuperAdministrator('super-administrator'));

        $list = $this->requestJson('GET', '/api/accounts');

        $this->assertResponseIsSuccessful();
        $this->assertSame([['id' => DemoData::SOLEAN_IT, 'corporateName' => 'SOLEAN IT']], self::recordsAt($list, 'items'));
        $this->assertSame(['self' => ['href' => '/api/accounts', 'method' => 'GET']], $list['_links']);
    }

    public function testTheAccountsComeByFiftyWithTheLinkToTheNextOnes(): void
    {
        $accounts = array_map(fn (int $number): string => $this->anAccountOpened(sprintf('Account %02d', $number)), range(1, 50));
        $this->login($this->aSuperAdministrator('super-administrator'));

        $first = $this->requestJson('GET', '/api/accounts');
        $next = $this->requestJson('GET', self::stringAt($first, '_links', 'next', 'href'));

        $this->assertSame([array_reverse($accounts), '/api/accounts?after='.$accounts[0]], [array_column(self::recordsAt($first, 'items'), 'id'), self::stringAt($first, '_links', 'next', 'href')]);
        $this->assertSame([DemoData::SOLEAN_IT], array_column(self::recordsAt($next, 'items'), 'id'));
    }

    private function anAccountOpened(string $name): string
    {
        $account = Account::open(new AccountId(self::newIdentity()), new LegalIdentity($name), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(AccountRepository::class)->save($account);

        return $account->id()->value;
    }
}
