<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges;

use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;

final readonly class HeldExchange
{
    /**
     * @param string       $status          an `ExchangeStatus` value
     * @param string       $channel         a `Channel` value
     * @param string       $direction       a `Direction` value
     * @param list<string> $organizationIds none once the exchange is left without an organization
     */
    public function __construct(
        public string $id,
        public string $holderId,
        public string $status,
        public string $channel,
        public string $direction,
        public \DateTimeImmutable $startsAt,
        public ?int $durationInMinutes,
        public ?string $place,
        public ?string $link,
        public bool $linkRequested,
        public ?string $contactId,
        public array $organizationIds,
        public bool $bookedByLink = false,
    ) {
    }

    public function tracked(): TrackedExchange
    {
        return new TrackedExchange(new ExchangeId($this->id), ExchangeStatus::from($this->status), $this->startsAt, Channel::from($this->channel), Direction::from($this->direction));
    }
}
