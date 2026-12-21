<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application;

use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeIntent;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeSituation;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangePossibilities;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An exchange in a timeline. Its channel, direction and status take the values of `Channel`, `Direction` and
 * `ExchangeStatus`. A cancelled exchange names who called it off, when someone said so, by the values of `Canceller`.
 * A planned exchange has a duration. A meeting has its place, and a video call has its link.
 * The exchange names the contact it was with, or none when it was with the organization itself.
 * Its text is flagged when the prospector reads it without the right to manage personal data.
 * Once its contact is forgotten, it says what still needs redacting.
 * It says whether its contact waits to be attached. Until then, the exchange is kept for no organization (ADR 0146).
 * It gives its campaign's id, or none once the campaign is erased (ADR 0145, 0235).
 * It says whether its contact booked it through its holder's public link (ADR 0164).
 * It names the provider of the mailbox it was imported from, or none when it was not imported (ADR 0174).
 * It says whether an AI created it, and names the member who holds it.
 */
final readonly class ExchangeInTimeline
{
    /**
     * @param string|null  $contactPresence a value of `ContactPresence`, or none for the organization itself
     * @param list<string> $organizationIds the organizations it is kept for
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
     * What the exchange offers its reader at the moment of reading, as its state allows it (`ExchangePossibilities`).
     *
     * @param string $readerId the id of the member who reads it
     *
     * @return list<string> the names of its `ExchangeIntent`s
     */
    #[\NoDiscard]
    public function possibleIntentsFor(string $readerId, \DateTimeImmutable $at): array
    {
        return array_map(static fn (ExchangeIntent $intent): string => $intent->name, ExchangePossibilities::given($this->situationFor(new MemberId($readerId), $at)));
    }

    /**
     * What decides what the exchange offers the member at that moment: its state, and whether the member holds it.
     */
    #[\NoDiscard]
    public function situationFor(MemberId $member, \DateTimeImmutable $at): ExchangeSituation
    {
        return new ExchangeSituation($this->attachmentCount, $this->toRedact, ExchangeStatus::from($this->status), $this->occurredAt <= $at, $member->value === $this->holderId, Channel::from($this->channel));
    }
}
