<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

final readonly class Outcome
{
    private function __construct(
        public ?LossReason $lossReason,
        public ?string $comment,
        public \DateTimeImmutable $closedAt,
    ) {
    }

    public static function won(\DateTimeImmutable $at): self
    {
        return new self(null, null, $at);
    }

    public static function lost(LossReason $reason, ?string $comment, \DateTimeImmutable $at): self
    {
        $comment = trim($comment ?? '');

        return new self($reason, '' === $comment ? null : $comment, $at);
    }

    #[\NoDiscard]
    public function isWon(): bool
    {
        return null === $this->lossReason;
    }
}
