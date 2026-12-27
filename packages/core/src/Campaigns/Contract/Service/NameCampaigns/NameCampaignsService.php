<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\NameCampaigns;

interface NameCampaignsService
{
    public function __invoke(NameCampaigns $query, NameCampaignsOutput $output): void;
}
