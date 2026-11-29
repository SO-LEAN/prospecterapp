<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\ListCampaigns;

/**
 * Every campaign of the member's team, each with the count of contacts it targets (ADR 0144), and the variables a
 * campaign's message can hold, read before any campaign exists.
 */
final readonly class ListCampaigns
{
    public function __construct(public string $memberId)
    {
    }
}
