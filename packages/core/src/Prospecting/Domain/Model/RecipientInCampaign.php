<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\Prospecting\Domain\Exception\CampaignNotRunning;
use Prospecter\Core\Prospecting\Domain\Exception\RecipientAlreadyProcessed;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownRecipient;

final readonly class RecipientInCampaign
{
    public function __construct(
        public CampaignId $campaign,
        public ContactId $contact,
        public Channel $channel,
        public bool $running,
        public bool $recipient,
        public bool $pending,
    ) {
    }

    #[\NoDiscard]
    public function exchangeFacts(\DateTimeImmutable $occurredAt, ?string $text): ExchangeFacts
    {
        return new ExchangeFacts($this->channel, Direction::Outbound, $occurredAt, $text);
    }

    /** The fingerprint is the same when an AI logs the sending and when it asks how it was logged (ADR 0166, 0195). */
    #[\NoDiscard]
    public function fingerprintOfSending(\DateTimeImmutable $occurredAt, ?string $text, MessageReference $reference): ExchangeFingerprint
    {
        return $reference->fingerprintOf($this->exchangeFacts($occurredAt, $text), $this->contact);
    }

    /**
     * @throws CampaignNotRunning
     * @throws UnknownRecipient
     * @throws RecipientAlreadyProcessed
     */
    public function ensureToHandle(): void
    {
        match (true) {
            !$this->running => throw CampaignNotRunning::toRun(),
            !$this->recipient => throw UnknownRecipient::identifiedBy($this->contact),
            !$this->pending => throw RecipientAlreadyProcessed::once(),
            default => null,
        };
    }
}
