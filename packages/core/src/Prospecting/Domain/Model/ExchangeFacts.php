<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\Prospecting\Domain\Exception\ChannelNotMissed;
use Prospecter\Core\Prospecting\Domain\Exception\ChannelNotPlanned;
use Prospecter\Core\Prospecting\Domain\Exception\LinkOnlyForAVideoCall;
use Prospecter\Core\Prospecting\Domain\Exception\PlaceOnlyForAMeeting;

final readonly class ExchangeFacts
{
    public ?string $text;
    public ?string $place;
    public bool $linkRequested;

    /**
     * @throws PlaceOnlyForAMeeting|LinkOnlyForAVideoCall
     */
    public function __construct(
        public Channel $channel,
        public Direction $direction,
        public \DateTimeImmutable $occurredAt,
        ?string $text = null,
        public ?Duration $duration = null,
        ?string $place = null,
        public ?VideoCallLink $link = null,
        bool $linkRequested = false,
    ) {
        $this->text = self::orNone($text);
        $this->place = self::orNone($place);
        self::ensureTheVenueFits($channel, $this->place, $link, $linkRequested);
        $this->linkRequested = $linkRequested && null === $link;
    }

    /**
     * @throws ChannelNotMissed
     */
    public function ensureMissable(ExchangeStatus $outcome): void
    {
        if (ExchangeStatus::Missed === $outcome && !$this->channel->mayBePlanned()) {
            throw ChannelNotMissed::because('Only a call, a meeting or a video call can be missed', 'missed', context: ['channel' => $this->channel->value]);
        }
    }

    private static function orNone(?string $written): ?string
    {
        return null === $written || '' === trim($written) ? null : $written;
    }

    /**
     * @throws PlaceOnlyForAMeeting|LinkOnlyForAVideoCall
     */
    private static function ensureTheVenueFits(Channel $channel, ?string $place, ?VideoCallLink $link, bool $linkRequested): void
    {
        if (null !== $place && !$channel->isHeldSomewhere()) {
            throw PlaceOnlyForAMeeting::because('Only a meeting can have a place', 'place', context: ['channel' => $channel->value]);
        }

        if ((null !== $link || $linkRequested) && !$channel->isJoinedByALink()) {
            throw LinkOnlyForAVideoCall::because('Only a video call can have a link', 'link', context: ['channel' => $channel->value]);
        }
    }

    /**
     * @throws ChannelNotPlanned
     */
    public static function planned(Channel $channel, \DateTimeImmutable $at, Duration $duration, ?string $agenda): self
    {
        if (!$channel->mayBePlanned()) {
            throw ChannelNotPlanned::because('Only a call, a meeting or a video call can be planned', 'channel', context: ['channel' => $channel->value]);
        }

        return new self($channel, Direction::Outbound, $at, $agenda, $duration);
    }

    /**
     * @throws LinkOnlyForAVideoCall
     */
    public function askingALink(): self
    {
        return new self($this->channel, $this->direction, $this->occurredAt, $this->text, $this->duration, $this->place, $this->link, linkRequested: true);
    }

    public function withText(?string $text): self
    {
        return new self($this->channel, $this->direction, $this->occurredAt, $text, $this->duration, $this->place, $this->link, $this->linkRequested);
    }

    public function happened(\DateTimeImmutable $at, ?string $report): self
    {
        return new self($this->channel, $this->direction, $at, $report, $this->duration, $this->place, $this->link, $this->linkRequested);
    }

    public function movedTo(\DateTimeImmutable $at, ?Duration $duration): self
    {
        return new self($this->channel, $this->direction, $at, $this->text, $duration ?? $this->duration, $this->place, $this->link, $this->linkRequested);
    }

    /**
     * @throws PlaceOnlyForAMeeting|LinkOnlyForAVideoCall
     */
    public function withVenue(?string $place, ?VideoCallLink $link): self
    {
        return new self($this->channel, $this->direction, $this->occurredAt, $this->text, $this->duration, $place, $link, $this->linkRequested);
    }

    public function keepingTheVenueOf(self $former): self
    {
        $joinedByALink = $this->channel->isJoinedByALink();

        return new self(
            $this->channel,
            $this->direction,
            $this->occurredAt,
            $this->text,
            $this->duration,
            $this->channel->isHeldSomewhere() ? $former->place : null,
            $joinedByALink ? $former->link : null,
            $joinedByALink && $former->linkRequested,
        );
    }
}
