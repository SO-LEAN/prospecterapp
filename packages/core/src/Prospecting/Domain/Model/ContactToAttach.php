<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachAttached;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachForgotten;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachHandedOver;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachMet;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachMetAgain;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachTransferred;
use Prospecter\Core\Prospecting\Domain\Event\UnattachedContactErased;
use Prospecter\Core\Prospecting\Domain\Exception\ColleagueWithoutPersonalData;
use Prospecter\Core\Prospecting\Domain\Exception\ContactToAttachOfAnother;
use Prospecter\Core\Prospecting\Domain\Exception\NotAColleague;
use Prospecter\Core\Prospecting\Domain\Rule\UnattachedErasure;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final class ContactToAttach implements ReleasesEvents
{
    use RecordsEvents;

    private const string COLLEAGUE = 'colleagueId';

    private \DateTimeImmutable $modifiedAt;

    private function __construct(
        private readonly ContactId $id,
        private readonly AccountId $accountId,
        private MemberId $holder,
        private \DateTimeImmutable $lastMeetingAt,
        private readonly \DateTimeZone $clock,
        private readonly \DateTimeImmutable $createdAt,
    ) {
        $this->modifiedAt = $createdAt;
    }

    /** The meeting's clock is kept, because the erasure's day is read on it (ADR 0146). */
    public static function metBy(Prospector $holder, ContactId $contact, \DateTimeImmutable $meeting, \DateTimeImmutable $at): self
    {
        $toAttach = new self($contact, $holder->accountId, $holder->id, $meeting, $meeting->getTimezone(), $at);
        $toAttach->recordThat(new ContactToAttachMet($holder->accountId, $holder->id, $contact, $at));

        return $toAttach;
    }

    public function id(): ContactId
    {
        return $this->id;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function isHeldBy(MemberId $member): bool
    {
        return $this->holder->equals($member);
    }

    public function isLeftUnattachedAt(\DateTimeImmutable $at): bool
    {
        return $at >= UnattachedErasure::from($this->lastMeetingAt, $this->clock);
    }

    public function meetAgainAt(\DateTimeImmutable $meeting, \DateTimeImmutable $at): void
    {
        if ($meeting <= $this->lastMeetingAt) {
            return;
        }

        $this->lastMeetingAt = $meeting;
        $this->modifiedAt = $at;
        $this->recordThat(new ContactToAttachMetAgain($this->accountId, $this->holder, $this->id, $at));
    }

    public function handOverTo(Prospector $holder, \DateTimeImmutable $meeting, \DateTimeImmutable $at): void
    {
        $this->holder = $holder->id;
        $this->lastMeetingAt = max($this->lastMeetingAt, $meeting);
        $this->modifiedAt = $at;
        $this->recordThat(new ContactToAttachHandedOver($this->accountId, $holder->id, $this->id, $at));
    }

    public function passOnTo(Prospector $holder, \DateTimeImmutable $at): void
    {
        $this->holder = $holder->id;
        $this->modifiedAt = $at;
        $this->recordThat(new ContactToAttachHandedOver($this->accountId, $holder->id, $this->id, $at));
    }

    /**
     * @throws ContactToAttachOfAnother
     * @throws NotAColleague
     * @throws ColleagueWithoutPersonalData
     */
    public function transferTo(Prospector $colleague, MemberId $by, \DateTimeImmutable $at): void
    {
        if (!$this->isHeldBy($by)) {
            throw ContactToAttachOfAnother::because('Only the member who holds a contact to attach transfers them');
        }
        if (!$colleague->accountId->equals($this->accountId)) {
            throw NotAColleague::because('A contact is transferred only to a member of their account', self::COLLEAGUE, context: [self::COLLEAGUE => $colleague->id->value]);
        }
        if (!$colleague->managesPersonalData) {
            throw ColleagueWithoutPersonalData::because('Only a colleague with the right to manage personal data holds a contact to attach', self::COLLEAGUE, context: [self::COLLEAGUE => $colleague->id->value]);
        }

        $this->holder = $colleague->id;
        $this->modifiedAt = $at;
        $this->recordThat(new ContactToAttachTransferred($this->accountId, $by, $this->id, $colleague->id, $at));
    }

    public function attachTo(OrganizationId $organization, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->modifiedAt = $at;
        $this->recordThat(new ContactToAttachAttached($this->accountId, $by, $this->id, $organization, $at));
    }

    /**
     * @throws NotPossibleInItsState
     */
    public function eraseLeftUnattached(\DateTimeImmutable $at): void
    {
        if (!$this->isLeftUnattachedAt($at)) {
            throw NotPossibleInItsState::because('A contact to attach can be erased only from the 30th day after their last meeting');
        }

        $this->modifiedAt = $at;
        $this->recordThat(new UnattachedContactErased($this->accountId, $this->holder, $this->id, $at));
    }

    public function forget(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->recordThat(new ContactToAttachForgotten($this->accountId, $by, $this->id, $at));
    }
}
