<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

/**
 * How an opportunity ended, and when: won, or lost for a reason with a comment.
 */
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

    /**
     * A blank comment is no comment.
     */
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
