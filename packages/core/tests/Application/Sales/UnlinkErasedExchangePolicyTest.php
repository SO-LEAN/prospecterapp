<?php

declare(strict_types=1);

namespace Tests\Core\Application\Sales;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Contract\Event\ExchangeFactsChanged;
use Prospecter\Core\Sales\Application\Opportunity\UnlinkErasedExchange\UnlinkErasedExchange;
use Prospecter\Core\Sales\Application\Policy\UnlinkErasedExchangePolicy;
use Prospecter\Core\Sales\Application\Port\OpportunitiesOfExchangeRetriever;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class UnlinkErasedExchangePolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string EXCHANGE = '01960000-0000-7000-8000-000000000002';
    private const string OPPORTUNITY = '01960000-0000-7000-8000-000000000003';
    private const string AT = '2026-12-10 09:00 UTC';

    public function testAnErasedExchangeLeavesEachOpportunityThatLinksIt(): void
    {
        $erased = new ExchangeFactsChanged(self::ACCOUNT, self::EXCHANGE, 3, false, null, null, new \DateTimeImmutable(self::AT));

        $this->assertEquals([self::OPPORTUNITY => new UnlinkErasedExchange(self::ACCOUNT, self::OPPORTUNITY, self::EXCHANGE, new \DateTimeImmutable(self::AT))], $this->policy()($erased));
    }

    public function testAnExchangeStillPresentStaysLinked(): void
    {
        $changed = new ExchangeFactsChanged(self::ACCOUNT, self::EXCHANGE, 3, true, 'done', new \DateTimeImmutable(self::AT), new \DateTimeImmutable(self::AT));

        $this->assertSame([], $this->policy()($changed));
    }

    private function policy(): UnlinkErasedExchangePolicy
    {
        return new UnlinkErasedExchangePolicy(new class implements OpportunitiesOfExchangeRetriever {
            public function linking(AccountId $accountId, ExchangeId $exchange): array
            {
                return $accountId->equals(new AccountId('01960000-0000-7000-8000-000000000001')) && $exchange->equals(new ExchangeId('01960000-0000-7000-8000-000000000002')) ? ['01960000-0000-7000-8000-000000000003'] : [];
            }
        });
    }
}
