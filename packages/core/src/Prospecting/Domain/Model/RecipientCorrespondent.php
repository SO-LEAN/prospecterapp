<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\Prospecting\Domain\Exception\CampaignNotRunning;
use Prospecter\Core\Prospecting\Domain\Exception\RecipientAlreadyProcessed;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownRecipient;

final readonly class RecipientCorrespondent extends Correspondent
{
    /**
     * @param list<OrganizationId> $organizationsOfTheContact
     */
    public function __construct(private RecipientInCampaign $recipient, array $organizationsOfTheContact)
    {
        parent::__construct($recipient->contact, $recipient->contact, $organizationsOfTheContact);
    }

    /**
     * @throws CampaignNotRunning|UnknownRecipient|RecipientAlreadyProcessed
     */
    #[\Override]
    public function ensureToHandle(): void
    {
        $this->recipient->ensureToHandle();
    }

    #[\Override]
    public function campaign(): CampaignId
    {
        return $this->recipient->campaign;
    }
}
