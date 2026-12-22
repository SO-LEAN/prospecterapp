<?php

declare(strict_types=1);

namespace Tests\App\Sales;

use App\Demo\DemoData;
use App\Sales\Persistence\ExchangeFactDocument;
use App\Shared\Typed;
use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;

class RebuildExchangeFactsCommandTest extends ApiTestCase
{
    private const string FACTS = 'EXCHANGES#';
    private const array THE_TWO_CALLS_WITH_ADA = [
        [1, true, 'done', '2026-10-13 08:00'],
        [1, true, 'done', '2026-10-14 07:00'],
    ];

    public function testTheRebuildKeepsTheFactsOfTheDemonstrationsTwoCallsWithAda(): void
    {
        $this->loseTheFacts();

        $this->assertStringContainsString('The exchanges\' facts are kept in Sales again for 1 account(s).', $this->rebuild());

        $this->assertSame(self::THE_TWO_CALLS_WITH_ADA, $this->keptFactsOfSoleanIt());
    }

    public function testTheRebuildOfOneAccountKeepsItsFacts(): void
    {
        $this->loseTheFacts();

        $this->assertStringContainsString('for 1 account(s)', $this->rebuild(['--account' => DemoData::SOLEAN_IT]));

        $this->assertSame(self::THE_TWO_CALLS_WITH_ADA, $this->keptFactsOfSoleanIt());
    }

    public function testTheRebuildOfOneAccountKeepsNoOtherAccountsFacts(): void
    {
        $this->loseTheFacts();

        $this->rebuild(['--account' => self::newIdentity()]);

        $this->assertSame([], self::tableOf('sales')->scan(self::FACTS));
    }

    /**
     * @return list<array{int, bool, ?string, ?string}> each fact's revision, presence, status and moment, the soonest first
     */
    private function keptFactsOfSoleanIt(): array
    {
        $facts = array_map(static fn (array $item): ExchangeFact => ExchangeFactDocument::fact(new AccountId(DemoData::SOLEAN_IT), $item), self::tableOf('sales')->scan(self::FACTS.DemoData::SOLEAN_IT));
        $kept = array_map(static fn (ExchangeFact $fact): array => [$fact->revision, $fact->present, $fact->status, $fact->notedAt?->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i')], $facts);
        usort($kept, static fn (array $one, array $other): int => $one[3] <=> $other[3]);

        return $kept;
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
