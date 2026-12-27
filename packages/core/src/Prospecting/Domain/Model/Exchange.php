<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\Prospecting\Domain\Event\AttachmentImported;
use Prospecter\Core\Prospecting\Domain\Event\AttachmentRemoved;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCampaignErased;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCampaignForgotten;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCancelled;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeContactForgotten;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCorrected;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeErased;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeJoinedCampaign;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeLeftWithoutOrganization;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedDone;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMarkedMissed;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMoved;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeNoLongerKeptFor;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeNoted;
use Prospecter\Core\Prospecting\Domain\Event\ExchangePlanned;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeRedacted;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeTextCorrected;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeVenueCorrected;
use Prospecter\Core\Prospecting\Domain\Event\FileAttached;
use Prospecter\Core\Prospecting\Domain\Event\VideoCallLinkReceived;
use Prospecter\Core\Prospecting\Domain\Exception\CampaignNotRunning;
use Prospecter\Core\Prospecting\Domain\Exception\ChannelNotMissed;
use Prospecter\Core\Prospecting\Domain\Exception\ExchangeAlreadyNoted;
use Prospecter\Core\Prospecting\Domain\Exception\ExchangeInTheFuture;
use Prospecter\Core\Prospecting\Domain\Exception\LinkOnlyForAVideoCall;
use Prospecter\Core\Prospecting\Domain\Exception\NoRoomForAnAttachment;
use Prospecter\Core\Prospecting\Domain\Exception\NothingToRedact;
use Prospecter\Core\Prospecting\Domain\Exception\NotTheHolder;
use Prospecter\Core\Prospecting\Domain\Exception\NotUpcoming;
use Prospecter\Core\Prospecting\Domain\Exception\NotYetDue;
use Prospecter\Core\Prospecting\Domain\Exception\PlaceOnlyForAMeeting;
use Prospecter\Core\Prospecting\Domain\Exception\PlannedExchangeInThePast;
use Prospecter\Core\Prospecting\Domain\Exception\RecipientAlreadyProcessed;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownAttachment;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownRecipient;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangeConformity;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangePossibilities;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangeReading;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Gesture\Origin;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final class Exchange implements ReleasesEvents
{
    use RecordsEvents;

    public const int MOST_ATTACHMENTS = 10;

    private \DateTimeImmutable $modifiedAt;
    private ?Correction $lastCorrection = null;
    private bool $contactForgotten = false;
    private ?Correction $redacted = null;
    private ?Cancellation $cancellation = null;
    private ?CampaignId $campaign = null;
    private ?ImportedEmail $importedFrom = null;
    private ?ExchangeFingerprint $fingerprint = null;
    private ?Erasure $erasure = null;
    private bool $bookedByLink = false;
    private Origin $origin = Origin::Hand;
    /** @var list<Attachment> */
    private array $attachments = [];

    /**
     * @param list<OrganizationId> $keptFor
     */
    private function __construct(
        private readonly ExchangeId $id,
        private readonly AccountId $accountId,
        private readonly MemberId $createdBy,
        private readonly ?ContactId $contact,
        private array $keptFor,
        private ExchangeFacts $facts,
        private ExchangeStatus $status,
        private readonly \DateTimeImmutable $createdAt,
    ) {
        $this->modifiedAt = $createdAt;
    }

    /**
     * @throws CampaignNotRunning|UnknownRecipient|RecipientAlreadyProcessed
     * @throws ExchangeInTheFuture|ChannelNotMissed
     */
    public static function noted(Gesture $gesture, ExchangeId $id, Correspondent $correspondent, Noting $noting): self
    {
        $correspondent->ensureToHandle();
        self::ensureHappenedBefore($noting->facts, $gesture->at);
        $noting->ensureMissable();
        $exchange = new self($id, $gesture->accountId, $gesture->by, $correspondent->contact, $correspondent->keptFor, $noting->facts, $noting->outcome, $gesture->at);
        $exchange->campaign = $correspondent->campaign();
        $exchange->importedFrom = $noting->importedFrom;
        $exchange->fingerprint = $noting->fingerprintWith($correspondent->identity);
        $exchange->origin = $gesture->origin;
        $exchange->recordThat(new ExchangeNoted($gesture->accountId, $gesture->by, $id, $gesture->at));

        return $exchange;
    }

    /**
     * @throws PlannedExchangeInThePast
     */
    public static function planned(Gesture $gesture, ExchangeId $id, ContactCorrespondent|OrganizationCorrespondent $correspondent, ExchangeFacts $facts): self
    {
        self::ensureToCome($facts->occurredAt, $gesture->at);
        $exchange = new self($id, $gesture->accountId, $gesture->by, $correspondent->contact, $correspondent->keptFor, $facts, ExchangeStatus::Planned, $gesture->at);
        $exchange->origin = $gesture->origin;
        $exchange->recordThat(new ExchangePlanned($gesture->accountId, $gesture->by, $id, $gesture->at));

        return $exchange;
    }

    /**
     * @throws PlannedExchangeInThePast
     */
    public static function bookedByAContact(Gesture $gesture, ExchangeId $id, ContactCorrespondent $contact, ExchangeFacts $facts): self
    {
        $exchange = self::planned($gesture, $id, $contact, $facts);
        $exchange->bookedByLink = true;

        return $exchange;
    }

    /**
     * @throws ExchangeInTheFuture
     */
    private static function ensureHappenedBefore(ExchangeFacts $facts, \DateTimeImmutable $at): void
    {
        if ($facts->occurredAt > $at) {
            throw ExchangeInTheFuture::because('A logged exchange cannot be in the future', 'occurredAt');
        }
    }

    /**
     * @throws PlannedExchangeInThePast
     */
    private static function ensureToCome(\DateTimeImmutable $plannedAt, \DateTimeImmutable $at): void
    {
        if (!self::isAMomentToCome($plannedAt, $at)) {
            throw PlannedExchangeInThePast::because('A planned exchange must be in the future', 'occurredAt');
        }
    }

    public static function isAMomentToCome(\DateTimeImmutable $moment, \DateTimeImmutable $at): bool
    {
        return $moment > $at;
    }

    public static function awaitsALink(bool $linkRequested, ExchangeStatus $status): bool
    {
        return $linkRequested && ExchangeStatus::Planned === $status;
    }

    public function id(): ExchangeId
    {
        return $this->id;
    }

    public function fingerprint(): ?ExchangeFingerprint
    {
        return $this->fingerprint;
    }

    public function leaveItsFingerprint(): void
    {
        $this->fingerprint = null;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function isToRedact(): bool
    {
        return ExchangeConformity::isToRedact($this->contactForgotten, null !== $this->redacted, [] !== $this->attachments);
    }

    private function awaitsRedaction(): bool
    {
        return ExchangeConformity::awaitsRedaction($this->contactForgotten, null !== $this->redacted);
    }

    /**
     * @return list<Attachment> in the order they were attached
     */
    public function attachments(): array
    {
        return $this->attachments;
    }

    /**
     * @return list<Attachment>
     */
    public function attachmentsReadBy(Prospector $prospector): array
    {
        return ExchangeReading::readsTheAttachments($prospector) ? $this->attachments : [];
    }

    /**
     * @throws UnknownAttachment
     */
    private function attachment(AttachmentId $id): Attachment
    {
        return array_find($this->attachments, static fn (Attachment $attachment): bool => $attachment->id->equals($id)) ?? throw UnknownAttachment::identifiedBy($id);
    }

    public function isTextFlaggedFor(Prospector $prospector): bool
    {
        return ExchangeReading::isTextFlagged(null !== $this->facts->text, $prospector);
    }

    /**
     * @throws ExchangeInTheFuture|ChannelNotMissed
     */
    public function correct(ExchangeFacts $facts, ExchangeStatus $outcome, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::CorrectExchange, $by, $at);
        self::ensureHappenedBefore($facts, $at);
        $facts->ensureMissable($outcome);
        $this->facts = $facts->keepingTheVenueOf($this->facts);
        $this->status = $outcome;
        $this->correctedBy($by, $at);
        $this->recordThat(new ExchangeCorrected($this->accountId, $by, $this->id, $at));
    }

    /**
     * @throws ExchangeAlreadyNoted|CampaignNotRunning|UnknownRecipient|RecipientAlreadyProcessed
     */
    public function joinCampaign(RecipientInCampaign $recipient, MemberId $by, \DateTimeImmutable $at): void
    {
        if (!$this->isTheSendingTo($recipient)) {
            throw ExchangeAlreadyNoted::because('This exchange was already logged', context: ['exchange' => $this->id->value]);
        }

        $recipient->ensureToHandle();
        $this->campaign = $recipient->campaign;
        $this->correctedBy($by, $at);
        $this->recordThat(new ExchangeJoinedCampaign($this->accountId, $by, $this->id, $at));
    }

    /** Nothing changes yet, so the repository need not save it. */
    public function campaignErased(\DateTimeImmutable $at): void
    {
        $this->recordThat(new ExchangeCampaignErased($this->accountId, $this->id, $at));
    }

    public function forgetCampaign(\DateTimeImmutable $at): void
    {
        if (null === $this->campaign) {
            return;
        }

        $this->campaign = null;
        $this->recordThat(new ExchangeCampaignForgotten($this->accountId, null, $this->id, $at));
    }

    private function isTheSendingTo(RecipientInCampaign $recipient): bool
    {
        return null === $this->campaign
            && true === $this->contact?->equals($recipient->contact)
            && $recipient->channel === $this->facts->channel
            && Direction::Outbound === $this->facts->direction;
    }

    /** Even a member without the right to manage personal data corrects the text, to redact it (ADR 0078). */
    public function correctText(?string $text, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::CorrectText, $by, $at);
        $this->facts = $this->facts->withText($text);
        $this->correctedBy($by, $at);
        $this->recordThat(new ExchangeTextCorrected($this->accountId, $by, $this->id, $at));
    }

    /**
     * Neither is personal data, so every prospector of the account corrects them.
     *
     * @throws PlaceOnlyForAMeeting|LinkOnlyForAVideoCall|NotPossibleInItsState
     */
    public function correctVenue(?string $place, ?VideoCallLink $link, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::CorrectVenue, $by, $at);
        $this->facts = $this->facts->withVenue($place, $link);
        $this->correctedBy($by, $at);
        $this->recordThat(new ExchangeVenueCorrected($this->accountId, $by, $this->id, $at));
    }

    public function receiveLink(VideoCallLink $link, \DateTimeImmutable $at): void
    {
        if (!$this->facts->linkRequested) {
            return;
        }

        $this->facts = $this->facts->withVenue($this->facts->place, $link);
        $this->modifiedAt = $at;
        $this->recordThat(new VideoCallLinkReceived($this->accountId, $this->createdBy, $this->id, $at));
    }

    /**
     * @throws NothingToRedact
     */
    public function declareConform(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::Redact, $by, $at);
        $this->modifiedAt = $at;
        $this->redacted = new Correction($by, $at);
        $this->recordThat(new ExchangeRedacted($this->accountId, $by, $this->id, $at));
    }

    private function correctedBy(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->modifiedAt = $at;
        $this->lastCorrection = new Correction($by, $at);
    }

    /**
     * @throws NotUpcoming|NotTheHolder|NotYetDue|ExchangeInTheFuture
     */
    public function markDone(\DateTimeImmutable $occurredAt, ?string $report, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::MarkExchangeDone, $by, $at);
        $facts = $this->facts->happened($occurredAt, $report);
        self::ensureHappenedBefore($facts, $at);
        $this->facts = $facts;
        $this->changeStatus(ExchangeStatus::Done, $at);
        $this->recordThat(new ExchangeMarkedDone($this->accountId, $by, $this->id, $at));
    }

    /**
     * @throws NotUpcoming|NotTheHolder|NotYetDue
     */
    public function markMissed(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::MarkExchangeMissed, $by, $at);
        $this->changeStatus(ExchangeStatus::Missed, $at);
        $this->recordThat(new ExchangeMarkedMissed($this->accountId, $by, $this->id, $at));
    }

    /**
     * @throws NotUpcoming|NotTheHolder|PlannedExchangeInThePast
     */
    public function moveTo(\DateTimeImmutable $plannedAt, ?Duration $duration, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::MoveExchange, $by, $at);
        self::ensureToCome($plannedAt, $at);
        $this->facts = $this->facts->movedTo($plannedAt, $duration);
        $this->modifiedAt = $at;
        $this->recordThat(new ExchangeMoved($this->accountId, $by, $this->id, $at));
    }

    /**
     * @throws NotUpcoming|NotTheHolder
     */
    public function cancel(?Canceller $canceller, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::CancelExchange, $by, $at);
        $this->cancelledBy(new Cancellation($by, $at, $canceller));
    }

    private function cancelledBy(Cancellation $cancellation): void
    {
        $this->cancellation = $cancellation;
        $this->changeStatus(ExchangeStatus::Cancelled, $cancellation->at);
        $this->recordThat(new ExchangeCancelled($this->accountId, $cancellation->by, $this->id, $cancellation->at));
    }

    private function changeStatus(ExchangeStatus $status, \DateTimeImmutable $at): void
    {
        $this->status = $status;
        $this->modifiedAt = $at;
    }

    public function erase(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->erasing($by, $at, withItsOrganization: false);
    }

    public function eraseWithItsOrganization(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->erasing($by, $at, withItsOrganization: true);
    }

    private function erasing(MemberId $by, \DateTimeImmutable $at, bool $withItsOrganization): void
    {
        $this->ensurePossible(ExchangeIntent::EraseExchange, $by, $at);
        $this->erasure = new Erasure($by, $at);
        $files = array_map(static fn (Attachment $attachment): string => $attachment->file, $this->attachments);
        $this->recordThat(new ExchangeErased($this->accountId, $by, $this->id, $files, $at, $this->contact, $this->campaign, $withItsOrganization, $this->keptFor));
    }

    /**
     * @throws NoRoomForAnAttachment
     */
    public function attach(Attachment $attachment, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::AttachFile, $by, $at);
        $this->attachments[] = $attachment;
        $this->modifiedAt = $at;
        $this->recordThat(new FileAttached($this->accountId, $by, $this->id, $attachment->id, $at));
    }

    /**
     * @throws NoRoomForAnAttachment
     */
    public function importAttachment(Attachment $attachment, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::AttachFile, $by, $at);
        $this->attachments[] = $attachment;
        $this->modifiedAt = $at;
        $this->recordThat(new AttachmentImported($this->accountId, $by, $this->id, $attachment->id, $attachment->file, $at));
    }

    /**
     * @throws UnknownAttachment
     */
    public function removeAttachment(AttachmentId $id, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->ensurePossible(ExchangeIntent::RemoveAttachment, $by, $at);
        $removed = $this->attachment($id);
        $this->attachments = array_values(array_filter($this->attachments, static fn (Attachment $attachment): bool => $attachment !== $removed));
        $this->modifiedAt = $at;
        $this->recordThat(new AttachmentRemoved($this->accountId, $by, $this->id, $id, $removed->file, $at));
    }

    public function stopKeepingFor(OrganizationId $organization, MemberId $by, \DateTimeImmutable $at): void
    {
        if (!array_any($this->keptFor, $organization->equals(...))) {
            return;
        }

        $this->keptFor = array_values(array_filter($this->keptFor, static fn (OrganizationId $keptFor): bool => !$keptFor->equals($organization)));
        $this->modifiedAt = $at;
        $this->recordThat(new ExchangeNoLongerKeptFor($this->accountId, $by, $this->id, $organization, $at));

        if (!$this->isKeptForAnOrganization()) {
            $this->recordThat(new ExchangeLeftWithoutOrganization($this->accountId, $by, $this->id, $at));
        }
    }

    public function forgetItsContact(MemberId $by, \DateTimeImmutable $at): void
    {
        $this->contactForgotten = true;
        $this->fingerprint = null;
        $this->modifiedAt = $at;
        $this->recordThat(new ExchangeContactForgotten($this->accountId, $by, $this->id, $at));

        if ($this->isToCome($at)) {
            $this->cancelledBy(new Cancellation($by, $at, null));
        }
    }

    private function isToCome(\DateTimeImmutable $at): bool
    {
        return ExchangeStatus::Planned === $this->status && $this->facts->occurredAt > $at;
    }

    public function isBookedByLink(): bool
    {
        return $this->bookedByLink;
    }

    public function isKeptForAnOrganization(): bool
    {
        return [] !== $this->keptFor;
    }

    public function contactToAttach(): ?ContactId
    {
        return self::isWithAContactToAttach(null !== $this->contact, $this->isKeptForAnOrganization()) ? $this->contact : null;
    }

    public static function isWithAContactToAttach(bool $withAContact, bool $keptForAnOrganization): bool
    {
        return $withAContact && !$keptForAnOrganization;
    }

    public function happensAt(): \DateTimeImmutable
    {
        return $this->facts->occurredAt;
    }

    public function keepFor(OrganizationId $organization, MemberId $by, \DateTimeImmutable $at): void
    {
        $this->keptFor = [$organization];
        $this->modifiedAt = $at;
        $this->recordThat(new ExchangeKeptFor($this->accountId, $by, $this->id, $organization, $at));
    }

    /**
     * @throws NoRoomForAnAttachment|NothingToRedact|NotPossibleInItsState|NotTheHolder
     */
    private function ensurePossible(ExchangeIntent $intent, MemberId $by, \DateTimeImmutable $at): void
    {
        $situation = new ExchangeSituation(count($this->attachments), $this->awaitsRedaction(), $this->status, $this->facts->occurredAt <= $at, $this->createdBy->equals($by), $this->facts->channel);

        if (in_array($intent, ExchangePossibilities::given($situation), true)) {
            return;
        }

        throw match ($intent) {
            ExchangeIntent::CorrectVenue => NotPossibleInItsState::because('Only a meeting or a video call can have a venue'),
            ExchangeIntent::AttachFile => NoRoomForAnAttachment::because(sprintf('An exchange can hold at most %d attachments', self::MOST_ATTACHMENTS)),
            ExchangeIntent::Redact => NothingToRedact::because('Only an exchange with a forgotten contact can be redacted'),
            ExchangeIntent::MarkExchangeDone, ExchangeIntent::MarkExchangeMissed, ExchangeIntent::MoveExchange, ExchangeIntent::CancelExchange => $this->whyNotHandledBy($by),
            ExchangeIntent::CorrectExchange => NotPossibleInItsState::because('Only an exchange that took place can be corrected'),
            default => NotPossibleInItsState::because(sprintf('%s is not possible now', $intent->name)),
        };
    }

    private function whyNotHandledBy(MemberId $by): NotUpcoming|NotTheHolder|NotYetDue
    {
        return match (true) {
            ExchangeStatus::Planned !== $this->status => NotUpcoming::because('Only an upcoming exchange can change'),
            !$this->createdBy->equals($by) => NotTheHolder::because('Only its holder can handle a planned exchange'),
            default => NotYetDue::because('A planned exchange can be marked done or missed only once its time has come'),
        };
    }
}
