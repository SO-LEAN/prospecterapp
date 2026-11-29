<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Campaigns\Contract\Event\CampaignErased;
use Prospecter\Core\Prospecting\Application\Exchange\ForgetErasedCampaign\ForgetErasedCampaign;
use Prospecter\Core\Prospecting\Application\Policy\ForgetErasedCampaignPolicy;

class ForgetErasedCampaignPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string CAMPAIGN = '01960000-0000-7000-8000-000000000002';
    private const string AT = '2026-11-25 09:00 UTC';

    public function testTheExchangesForgetTheCampaignTheOperationsErased(): void
    {
        $event = new CampaignErased(self::ACCOUNT, self::CAMPAIGN, new \DateTimeImmutable(self::AT));

        $this->assertEquals(new ForgetErasedCampaign(
            accountId: self::ACCOUNT,
            campaignId: self::CAMPAIGN,
            executedAt: new \DateTimeImmutable(self::AT),
        ), new ForgetErasedCampaignPolicy()($event));
    }
}
