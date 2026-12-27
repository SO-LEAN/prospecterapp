<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts;

use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ListedContact
{
    public function __construct(
        public string $personId,
        public \DateTimeImmutable $knownSince,
        public ?\DateTimeImmutable $lastConversation = null,
        public bool $interlocutorOfAnOpenOpportunity = false,
        public ?string $holder = null,
    ) {
    }

    public function temperatureAt(\DateTimeImmutable $asOf): Temperature
    {
        return Temperature::of($this->interlocutorOfAnOpenOpportunity, $this->lastConversation, $asOf);
    }

    public function isHeldByAnotherThan(MemberId $member): bool
    {
        return null !== $this->holder && $member->value !== $this->holder;
    }
}
