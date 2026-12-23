<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ViewExchange;

use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactPresence;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeIntent;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeSituation;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangeConformity;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangePossibilities;

final readonly class ExchangeDetail
{
    /**
     * @param string|null            $contactPresence    a `ContactPresence` value, none for the organization itself
     * @param string                 $channel            a `Channel` value
     * @param string                 $direction          a `Direction` value
     * @param string                 $status             an `ExchangeStatus` value
     * @param string|null            $canceller          a `Canceller` value
     * @param list<string>           $organizationIds
     * @param list<AttachmentDetail> $attachments        in the order they were attached
     * @param string|null            $campaignId         none once the campaign is erased (ADR 0152, 0235)
     * @param string|null            $providerMessageId  none for an exchange imported before Prospecter kept it (ADR 0174)
     * @param OrganizationSheet|null $organizationItself while it is still known
     */
    public function __construct(
        public string $id,
        public string $accountId,
        public ?string $personId,
        public ?string $contactPresence,
        public string $channel,
        public string $direction,
        public \DateTimeImmutable $occurredAt,
        public string $status,
        public ?string $canceller,
        public ?int $durationInMinutes,
        public ?string $text,
        public ?string $place,
        public ?string $link,
        public bool $linkAwaited,
        public bool $textFlagged,
        public bool $textToRedact,
        public bool $toRedact,
        public array $organizationIds,
        public string $createdBy,
        public \DateTimeImmutable $createdAt,
        public ?string $correctedBy,
        public ?\DateTimeImmutable $correctedAt,
        public ?string $redactedBy,
        public ?\DateTimeImmutable $redactedAt,
        public array $attachments,
        public int $hiddenAttachments,
        public ?string $campaignId = null,
        public bool $bookedByLink = false,
        public ?string $importedFrom = null,
        public ?string $providerMessageId = null,
        public bool $createdByAnAI = false,
        public ?OrganizationSheet $organizationItself = null,
    ) {
    }

    /**
     * @param \DateTimeImmutable|null $movedFrom the moment it was moved from, when read just after a move (ADR 0135)
     *
     * @return list<string> `ExchangeIntent` names
     */
    #[\NoDiscard]
    public function possibleIntentsFor(string $readerId, \DateTimeImmutable $at, ?\DateTimeImmutable $movedFrom = null): array
    {
        return array_map(static fn (ExchangeIntent $intent): string => $intent->name, ExchangePossibilities::given(new ExchangeSituation(
            count($this->attachments) + $this->hiddenAttachments,
            ExchangeConformity::awaitsRedaction(ContactPresence::Forgotten->value === $this->contactPresence, null !== $this->redactedBy),
            ExchangeStatus::from($this->status),
            $this->occurredAt <= $at,
            $readerId === $this->createdBy,
            Channel::from($this->channel),
            null !== $movedFrom && Exchange::isAMomentToCome($movedFrom, $at),
        )));
    }
}
