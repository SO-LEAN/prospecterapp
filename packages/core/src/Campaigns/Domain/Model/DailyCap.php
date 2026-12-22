<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

use Prospecter\Core\Campaigns\Domain\Exception\InvalidDailyCap;

/**
 * A daily cap keeps the member's mailbox or LinkedIn account from being flagged.
 */
final readonly class DailyCap
{
    private function __construct(public int $sends)
    {
    }

    /**
     * @throws InvalidDailyCap
     */
    public static function of(int $sends): self
    {
        return $sends < 1 ? throw InvalidDailyCap::belowOne() : new self($sends);
    }

    #[\NoDiscard]
    public function isReachedBy(int $processed): bool
    {
        return $processed >= $this->sends;
    }

    /**
     * @throws InvalidDailyCap
     */
    public static function orNone(?int $sends): ?self
    {
        return null === $sends ? null : self::of($sends);
    }
}
