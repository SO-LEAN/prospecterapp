<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\NameCampaigns;

interface NameCampaignsOutput
{
    /**
     * @param array<string, string> $names by campaign id
     */
    public function present(array $names): void;
}
