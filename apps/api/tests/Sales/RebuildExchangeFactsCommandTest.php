<?php

declare(strict_types=1);

namespace Tests\App\Sales;

use App\Demo\DemoData;
use App\Shared\Typed;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;

class RebuildExchangeFactsCommandTest extends ApiTestCase
{
    private const string FACTS = 'EXCHANGES#';

    public function testTheRebuildKeepsEveryExchangeFactOfTheAccounts(): void
    {
        $this->loseTheFacts();

        $this->assertStringContainsString('kept again in Sales for', $this->rebuild());

        $this->assertNotSame([], self::tableOf('sales')->scan(self::FACTS.DemoData::SOLEAN_IT));
    }

    public function testTheRebuildOfOneAccount(): void
    {
        $this->loseTheFacts();

        $this->assertStringContainsString('for 1 account(s)', $this->rebuild(['--account' => DemoData::SOLEAN_IT]));

        $this->assertNotSame([], self::tableOf('sales')->scan(self::FACTS.DemoData::SOLEAN_IT));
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
