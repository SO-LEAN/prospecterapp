<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ConsultHeldExchanges;

use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;

/**
 * An exchange as its holder holds it, read without restoring it. It has its status, its channel and its direction,
 * with the values of `ExchangeStatus`, `Channel` and `Direction`. It has the organizations it is kept for. It has none once it is left without an
 * organization and is about to be erased.
 */
final readonly class HeldExchange
{
    /**
     * @param list<string> $organizationIds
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

    /**
     * As much of it as an organization's follow-up needs.
     */
    public function tracked(): TrackedExchange
    {
        return new TrackedExchange(new ExchangeId($this->id), ExchangeStatus::from($this->status), $this->startsAt, Channel::from($this->channel), Direction::from($this->direction));
    }
}
