<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ContactStanding
{
    private function __construct(
        public \DateTimeImmutable $knownSince,
        public ?MemberId $holder,
        public bool $interlocutorOfAnOpenOpportunity,
    ) {
    }

    /**
     * @param \DateTimeImmutable|null $knownSince none once the account no longer knows the contact
     */
    public static function from(?self $kept, ?\DateTimeImmutable $knownSince, ?MemberId $holder, bool $interlocutorOfAnOpenOpportunity): ?self
    {
        return null === $knownSince ? null : new self(min($kept->knownSince ?? $knownSince, $knownSince), $holder, $interlocutorOfAnOpenOpportunity);
    }
}
