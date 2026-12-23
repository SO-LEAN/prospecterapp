<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeIntent;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeSituation;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangePossibilities;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ExchangeInTimeline
{
    /**
     * @param string       $channel         a `Channel` value
     * @param string       $direction       a `Direction` value
     * @param string       $status          an `ExchangeStatus` value
     * @param string|null  $canceller       a `Canceller` value, when someone said who called it off
     * @param string|null  $contactPresence a `ContactPresence` value, none for the organization itself
     * @param list<string> $organizationIds
     */
    public function __construct(
        public string $id,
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
        public bool $textFlagged,
        public bool $textToRedact,
        public bool $toRedact,
        public array $organizationIds,
        public int $attachmentCount,
        public bool $withAContactToAttach,
        public string $holderId,
        public ?string $campaignId = null,
        public bool $bookedByLink = false,
        public ?string $importedFrom = null,
        public bool $createdByAnAI = false,
    ) {
    }

    /**
     * @return list<string> the names of its `ExchangeIntent`s
     */
    #[\NoDiscard]
    public function possibleIntentsFor(string $readerId, \DateTimeImmutable $at): array
    {
        return array_map(static fn (ExchangeIntent $intent): string => $intent->name, ExchangePossibilities::given($this->situationFor(new MemberId($readerId), $at)));
    }

    #[\NoDiscard]
    public function situationFor(MemberId $member, \DateTimeImmutable $at): ExchangeSituation
    {
        return new ExchangeSituation($this->attachmentCount, $this->toRedact, ExchangeStatus::from($this->status), $this->occurredAt <= $at, $member->value === $this->holderId, Channel::from($this->channel));
    }
}
