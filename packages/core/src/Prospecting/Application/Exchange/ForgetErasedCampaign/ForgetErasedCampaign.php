<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ForgetErasedCampaign;

final readonly class ForgetErasedCampaign
{
    public function __construct(
        public string $accountId,
        public string $campaignId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
