<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Exchange\ForgetCampaignOfExchange\ForgetCampaignOfExchange;
use Prospecter\Core\Prospecting\Application\Policy\ForgetCampaignOfExchangePolicy;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCampaignErased;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

class ForgetCampaignOfExchangePolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string EXCHANGE = '01960000-0000-7000-8000-000000000002';
    private const string AT = '2026-11-25 09:00 UTC';

    public function testEachExchangeForgetsTheErasedCampaignOnItsOwn(): void
    {
        $event = new ExchangeCampaignErased(new AccountId(self::ACCOUNT), new ExchangeId(self::EXCHANGE), new \DateTimeImmutable(self::AT));

        $this->assertEquals(new ForgetCampaignOfExchange(
            exchangeId: self::EXCHANGE,
            executedAt: new \DateTimeImmutable(self::AT),
        ), new ForgetCampaignOfExchangePolicy()($event));
    }
}
