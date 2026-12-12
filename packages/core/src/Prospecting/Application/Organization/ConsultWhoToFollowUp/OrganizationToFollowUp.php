<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ConsultWhoToFollowUp;

/**
 * An organization to follow up, and why.
 */
final readonly class OrganizationToFollowUp
{
    /**
     * @param string      $reason              `missedCall` or `quiet`
     * @param int|null    $quietForDays        the days since its last exchange held, on the reader's clock, none
     *                                         without one
     * @param string|null $lastExchangeChannel the channel of its last exchange held
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $reason,
        public ?int $quietForDays,
        public ?\DateTimeImmutable $lastExchangeAt,
        public ?string $lastExchangeChannel,
        public ?\DateTimeImmutable $missedCallAt,
    ) {
    }
}
