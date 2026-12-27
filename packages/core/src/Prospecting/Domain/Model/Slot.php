<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class Slot
{
    public function __construct(public \DateTimeImmutable $start, public Duration $duration)
    {
    }

    #[\NoDiscard]
    public function end(): \DateTimeImmutable
    {
        return $this->duration->endOf($this->start);
    }

    #[\NoDiscard]
    public function hasEndedBy(\DateTimeImmutable $moment): bool
    {
        return $this->end() <= $moment;
    }

    #[\NoDiscard]
    public function overlaps(self $other): bool
    {
        return $this->start < $other->end() && $other->start < $this->end();
    }

    #[\NoDiscard]
    public function earliestStartOfAnOverlap(): \DateTimeImmutable
    {
        return $this->start->modify(sprintf('-%d minutes', Duration::LONGEST));
    }
}
