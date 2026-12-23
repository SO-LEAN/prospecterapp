<?php

declare(strict_types=1);

namespace App\Prospecting;

use Prospecter\Core\Campaigns\Contract\Service\NameCampaigns\KeptCampaignNames;
use Prospecter\Core\Campaigns\Contract\Service\NameCampaigns\NameCampaigns;
use Prospecter\Core\Campaigns\Contract\Service\NameCampaigns\NameCampaignsService;

final readonly class CampaignNames
{
    public function __construct(private NameCampaignsService $nameCampaigns)
    {
    }

    /**
     * @param list<string> $campaignIds
     *
     * @return array<string, string> by campaign id, a campaign the account no longer has absent
     */
    public function of(string $accountId, array $campaignIds): array
    {
        if ([] === $campaignIds) {
            return [];
        }

        $kept = new KeptCampaignNames();
        ($this->nameCampaigns)(new NameCampaigns($accountId, $campaignIds), $kept);

        return $kept->names;
    }
}
