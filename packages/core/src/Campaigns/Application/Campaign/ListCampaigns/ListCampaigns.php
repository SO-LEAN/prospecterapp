<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\ListCampaigns;

final readonly class ListCampaigns
{
    public function __construct(public string $memberId)
    {
    }
}
