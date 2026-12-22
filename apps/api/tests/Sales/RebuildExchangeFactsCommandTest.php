<?php

declare(strict_types=1);

namespace Tests\App\Sales;

use App\Demo\DemoData;
use App\Shared\Typed;
use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Port\PublishedExchangeFacts;
use Prospecter\Core\Sales\Domain\Repository\ExchangeFactRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;

class RebuildExchangeFactsCommandTest extends ApiTestCase
{
    private const string FACTS = 'EXCHANGES#';

    public function testTheRebuildKeepsEachExchangeFactAsProspectingGivesIt(): void
    {
        $this->loseTheFacts();

        $this->assertStringContainsString('The exchanges\' facts are kept in Sales again for 1 account(s).', $this->rebuild());

        $published = [...self::service(PublishedExchangeFacts::class)->of(new AccountId(DemoData::SOLEAN_IT))];
        $this->assertNotSame([], $published);
        $this->assertEquals($published, array_map(static fn (ExchangeFact $fact): ?ExchangeFact => self::service(ExchangeFactRepository::class)->find($fact->accountId, $fact->id), $published));
    }

    public function testTheRebuildOfOneAccountKeepsNoOtherAccountsFacts(): void
    {
        $this->loseTheFacts();

        $this->assertStringContainsString('for 1 account(s)', $this->rebuild(['--account' => self::newIdentity()]));

        $this->assertSame([], self::tableOf('sales')->scan(self::FACTS));
    }

    public function testARebuildWritesOnlySalesTable(): void
    {
        $before = $this->otherTables();

        $this->rebuild();

        $this->assertEquals($before, $this->otherTables());
    }

    /**
     * @param array<string, string> $options
     */
    private function rebuild(array $options = []): string
    {
        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:sales:exchange-facts:rebuild'));
        $tester->execute($options);
        $tester->assertCommandIsSuccessful();

        return Typed::string(preg_replace('/\s+/', ' ', $tester->getDisplay()));
    }

    private function loseTheFacts(): void
    {
        $table = self::tableOf('sales');
        $table->batch([], array_map(static fn (array $item): array => [Typed::string($item['PK']), Typed::string($item['SK'])], $table->scan(self::FACTS)));
        $this->assertSame([], $table->scan(self::FACTS));
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function otherTables(): array
    {
        $items = [];

        foreach (['accounts', 'personal_data', 'prospecting', 'reporting', 'campaigns'] as $context) {
            $items[$context] = self::tableOf($context)->scan('');
        }

        return $items;
    }
}
