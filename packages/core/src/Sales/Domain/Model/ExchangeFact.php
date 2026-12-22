<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * What Prospecting last published about an exchange, kept as Sales' own fact (ADR 0217). The facts arrive in any
 * order, and an erasure comes at revision 0.
 */
final readonly class ExchangeFact
{
    private const string CANCELLED = 'cancelled';

    public function __construct(
        public AccountId $accountId,
        public ExchangeId $id,
        public int $revision,
        public bool $present,
        public ?string $status,
        public ?\DateTimeImmutable $notedAt,
    ) {
    }

    public function replaces(?self $kept): bool
    {
        return null === $kept || !$kept->isErasure() && ($this->isErasure() || $this->revision > $kept->revision);
    }

    private function isErasure(): bool
    {
        return !$this->present;
    }

    public function heldAt(): ?\DateTimeImmutable
    {
        return self::CANCELLED === $this->status ? null : $this->notedAt;
    }
}
