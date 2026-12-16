<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Contract\Event;

/**
 * An integration event published to the other contexts (ADR 0046, 0047). It gives an opportunity's state after a
 * change, as its facts count it. It names the organization the opportunity deals with. It lists the stages the
 * opportunity entered, in order, by their codes (`discovery`, `qualification`, `proposal`, `clientInterviews`,
 * `negotiation`), and the moment it entered each one, at the same position. A closed opportunity gives its outcome
 * (`won` or `lost`), its loss reason's code when lost (`price`, `timing`, `anotherCandidateChosen`, `projectAbandoned`,
 * `other`) and when it was closed. It names its interlocutor, the contact the account deals with, when it has one.
 * The highest revision is the latest. An erased opportunity is absent, at revision 0, with no stage, and still names
 * its organization. Its first version names no organization, and its second no interlocutor.
 */
final readonly class OpportunityFactsChanged
{
    /**
     * @param list<string>             $stages
     * @param list<\DateTimeImmutable> $stagesEnteredAt
     */
    public function __construct(
        public string $accountId,
        public string $opportunityId,
        public int $revision,
        public bool $present,
        public array $stages,
        public array $stagesEnteredAt,
        public ?string $outcome,
        public ?string $lossReason,
        public ?\DateTimeImmutable $closedAt,
        public \DateTimeImmutable $occurredAt,
        public ?string $organizationId = null,
        public ?string $interlocutorId = null,
    ) {
    }
}
