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

/**
 * Aggregate root: a contact of the account that no organization names yet. The person took a meeting with a member
 * before anyone knew whom they work for (ADR 0146). The member who meets them holds them, with their exchanges and
 * to-dos, until someone attaches them to an organization. A contact who is never attached is erased from the start of
 * the 30th day after their last meeting. That day is read on the clock the meeting was given in.
 */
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

    /**
     * The meeting's clock is kept, because the erasure's day is read on it.
     */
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

    /**
     * A meeting after the last one pushes the erasure back. An earlier one changes nothing.
     */
    public function meetAgainAt(\DateTimeImmutable $meeting, \DateTimeImmutable $at): void
    {
        if ($meeting <= $this->lastMeetingAt) {
            return;
        }

        $this->lastMeetingAt = $meeting;
        $this->modifiedAt = $at;
        $this->recordThat(new ContactToAttachMetAgain($this->accountId, $this->holder, $this->id, $at));
    }

    /**
     * The contact booked through another member's public link. From then on, that member meets and holds them. What
     * the former holder logged with them stays the former holder's (ADR 0164).
     */
    public function handOverTo(Prospector $holder, \DateTimeImmutable $meeting, \DateTimeImmutable $at): void
    {
        $this->holder = $holder->id;
        $this->lastMeetingAt = max($this->lastMeetingAt, $meeting);
        $this->modifiedAt = $at;
        $this->recordThat(new ContactToAttachHandedOver($this->accountId, $holder->id, $this->id, $at));
    }

    /**
     * Their holder was removed from the account: the administrator who removed them holds the contact from then on. The
     * erasure keeps its day.
     */
    public function passOnTo(Prospector $holder, \DateTimeImmutable $at): void
    {
        $this->holder = $holder->id;
        $this->modifiedAt = $at;
        $this->recordThat(new ContactToAttachHandedOver($this->accountId, $holder->id, $this->id, $at));
    }

    /**
     * Its holder hands them to a colleague, who follows them better or takes over their sector. The colleague manages
     * personal data, as every holder does (ADR 0146). What the holder planned with them stays the holder's.
     *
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
     * Its holder, the member who collected the contact, erases them because nobody attached them in time.
     *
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

    /**
     * A member erased their person in PersonalData: whoever holds them, they are no longer to attach.
     */
    public function forget(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->recordThat(new ContactToAttachForgotten($this->accountId, $by, $this->id, $at));
    }
}
