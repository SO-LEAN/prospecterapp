<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\PublishCampaignErased;

use Prospecter\Core\Campaigns\Contract\Event as Published;
use Prospecter\Core\Campaigns\Domain\Event\CampaignErased;
use Prospecter\Core\SharedKernel\Application\Handler\EventHandler;
use Prospecter\Core\SharedKernel\Application\Port\Events;

/**
 * Tells the other contexts in the published language that the operations erased a campaign (ADR 0046).
 */
final readonly class PublishCampaignErasedHandler implements EventHandler
{
    public function __construct(private Events $events)
    {
    }

    public function __invoke(CampaignErased $event): void
    {
        $this->events->publish(new Published\CampaignErased((string) $event->accountId, (string) $event->campaign, $event->occurredAt));
    }
}
