<?php

declare(strict_types=1);

namespace App\Campaigning;

use App\Campaigning\Resource\CampaignMessageResource;
use Prospecter\Core\Campaigns\Application\Campaign\RenderCampaignMessage\KeptCampaignMessage;
use Prospecter\Core\Campaigns\Application\Campaign\RenderCampaignMessage\RenderCampaignMessage;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/** A campaign's message, which the core renders for one of its contacts. */
final readonly class CampaignMessages
{
    public function __construct(#[Target] private QueryHandler $renderCampaignMessage)
    {
    }

    public function renderedFor(string $memberId, string $campaignId, string $contactId): CampaignMessageResource
    {
        $kept = new KeptCampaignMessage();
        $this->renderCampaignMessage->__invoke(new RenderCampaignMessage($memberId, $campaignId, $contactId), $kept);
        $message = $kept->message ?? throw new \LogicException('The message was not presented');

        return new CampaignMessageResource($message->subject, $message->text);
    }
}
