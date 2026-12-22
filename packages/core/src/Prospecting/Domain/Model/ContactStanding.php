<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Where a contact the account knows stands, to list them: since when Prospecting knows them, the member who holds them
 * while they wait to be attached, and whether an open opportunity names them as its interlocutor.
 */
final readonly class ContactStanding
{
    private function __construct(
        public \DateTimeImmutable $knownSince,
        public ?MemberId $holder,
        public bool $interlocutorOfAnOpenOpportunity,
    ) {
    }

    /**
     * @param \DateTimeImmutable|null $knownSince the earliest moment the account's organizations or its contacts to
     *                                            attach give, none once the account no longer knows the contact
     */
    public static function from(?self $kept, ?\DateTimeImmutable $knownSince, ?MemberId $holder, bool $interlocutorOfAnOpenOpportunity): ?self
    {
        return null === $knownSince ? null : new self(min($kept->knownSince ?? $knownSince, $knownSince), $holder, $interlocutorOfAnOpenOpportunity);
    }
}
