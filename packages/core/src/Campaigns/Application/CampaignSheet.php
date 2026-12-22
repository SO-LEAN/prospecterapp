<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application;

use Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending\PendingRecipientsResponse;

final readonly class CampaignSheet
{
    /**
     * @param string                          $channel         `email`, `call`, `sms` or `linkedIn`
     * @param list<string>                    $tags            with their `#`
     * @param list<string>                    $targetedTags    the chosen tags and the channel's
     * @param string                          $messageMode     `asIs` or `adapted`
     * @param string                          $status          `draft`, `frozen`, `started`, `stopped` or `ended`
     * @param array<string, RecipientInSheet> $recipients      by contact id, in the order added
     * @param list<string>                    $possibleIntents the names of the intents its state allows (`ReviseCampaign`,
     *                                                         `DiscardCampaign`, `FreezeCampaign`, `AddRecipients`,
     *                                                         `RemoveRecipient`, `StartCampaign`, `StopCampaign`, `RunCampaign`)
     * @param int|null                        $dailyCap        only a guard
     */
    public function __construct(
        public string $id,
        public string $accountId,
        public string $name,
        public string $channel,
        public array $tags,
        public array $targetedTags,
        public string $message,
        public ?string $subject,
        public string $messageMode,
        public string $status,
        public bool $followsTheTags,
        public bool $running,
        public int $processed,
        public int $dismissed,
        public array $recipients,
        public string $authorId,
        public array $possibleIntents,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $modifiedAt,
        public ?\DateTimeImmutable $startedAt,
        public ?\DateTimeImmutable $stoppedAt,
        public ?\DateTimeImmutable $endedAt,
        public ?int $dailyCap = null,
    ) {
    }

    /**
     * @param list<string> $personIds
     */
    #[\NoDiscard]
    public function recipientsAmong(array $personIds): PendingRecipientsResponse
    {
        $recipients = array_values(array_filter($personIds, fn (string $id): bool => isset($this->recipients[$id])));

        return new PendingRecipientsResponse(
            $this->id,
            $this->channel,
            $this->running,
            $recipients,
            array_values(array_filter($recipients, fn (string $id): bool => $this->recipients[$id]->pending)),
        );
    }
}
