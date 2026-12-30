<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Campaigns\Domain\Event\CampaignDiscarded;
use Prospecter\Core\Campaigns\Domain\Event\CampaignEnded;
use Prospecter\Core\Campaigns\Domain\Event\CampaignErased;
use Prospecter\Core\Campaigns\Domain\Event\CampaignFrozen;
use Prospecter\Core\Campaigns\Domain\Event\CampaignPrepared;
use Prospecter\Core\Campaigns\Domain\Event\CampaignResumed;
use Prospecter\Core\Campaigns\Domain\Event\CampaignRevised;
use Prospecter\Core\Campaigns\Domain\Event\CampaignStarted;
use Prospecter\Core\Campaigns\Domain\Event\CampaignStopped;
use Prospecter\Core\Campaigns\Domain\Event\DailyCapSet;
use Prospecter\Core\Campaigns\Domain\Event\RecipientAdded;
use Prospecter\Core\Campaigns\Domain\Event\RecipientDismissed;
use Prospecter\Core\Campaigns\Domain\Event\RecipientExchangeForgotten;
use Prospecter\Core\Campaigns\Domain\Event\RecipientForgotten;
use Prospecter\Core\Campaigns\Domain\Event\RecipientProcessed;
use Prospecter\Core\Campaigns\Domain\Event\RecipientRemoved;
use Prospecter\Core\Campaigns\Domain\Event\RecipientReopened;
use Prospecter\Core\Campaigns\Domain\Event\RecipientsAddedByTags;
use Prospecter\Core\Campaigns\Domain\Exception\CampaignNotRunning;
use Prospecter\Core\Campaigns\Domain\Exception\CampaignWithoutRecipient;
use Prospecter\Core\Campaigns\Domain\Model\Addressee;
use Prospecter\Core\Campaigns\Domain\Model\Campaign;
use Prospecter\Core\Campaigns\Domain\Model\CampaignBrief;
use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Model\CampaignIntent;
use Prospecter\Core\Campaigns\Domain\Model\CampaignName;
use Prospecter\Core\Campaigns\Domain\Model\CampaignStatus;
use Prospecter\Core\Campaigns\Domain\Model\Candidate;
use Prospecter\Core\Campaigns\Domain\Model\Channel;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\ContactTags;
use Prospecter\Core\Campaigns\Domain\Model\DailyCap;
use Prospecter\Core\Campaigns\Domain\Model\LoggedExchange;
use Prospecter\Core\Campaigns\Domain\Model\MessageTemplate;
use Prospecter\Core\Campaigns\Domain\Model\Reach;
use Prospecter\Core\Campaigns\Domain\Model\Recipient;
use Prospecter\Core\Campaigns\Domain\Model\RecipientOutcome;
use Prospecter\Core\Campaigns\Domain\Model\Recipients;
use Prospecter\Core\Campaigns\Domain\Model\RecipientStatus;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\Campaigns\Domain\Model\Targeting;
use Prospecter\Core\Campaigns\Domain\Rule\CampaignPossibilities;
use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\StateOf;

/** A campaign refuses each intent exactly when its state does not allow it. Otherwise, the intent records its event. */
final class CampaignTest extends TestCase
{
    private const string ACCOUNT = '0190a1c0-0000-7000-8000-000000000001';
    private const string ME = '0190a1c0-0000-7000-8000-000000000002';
    private const string CAMPAIGN = '0190a1c0-0000-7000-8000-000000000003';
    private const string ADA = '0190a1c0-0000-7000-8000-000000000004';
    private const string ALAN = '0190a1c0-0000-7000-8000-000000000005';
    private const string EXCHANGE = '0190a1c0-0000-7000-8000-000000000006';
    private const string OTHER_EXCHANGE = '0190a1c0-0000-7000-8000-000000000007';
    private const string THEIR_ORGANIZATION = '0190a1c0-0000-7000-8000-000000000008';
    private const string NOW = '2026-11-17 10:00';

    public function testPreparingRecordsIt(): void
    {
        $this->assertEquals([new CampaignPrepared(new AccountId(self::ACCOUNT), new MemberId(self::ME), new CampaignId(self::CAMPAIGN), $this->now())], $this->prepared()->releaseEvents());
    }

    public function testErasingACampaignRecordsItWithoutAMember(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->releaseEvents();

        $campaign->erase($this->later());

        $this->assertEquals([new CampaignErased(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), $this->later())], $campaign->releaseEvents());
    }

    public function testForgettingARecipientRecordsItWithoutAMember(): void
    {
        $campaign = $this->in(CampaignStatus::Frozen);
        $campaign->releaseEvents();

        $campaign->forget(new ContactId(self::ADA), $this->later());

        $this->assertEquals([new RecipientForgotten(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), new ContactId(self::ADA), $this->later())], $campaign->releaseEvents());
    }

    public function testProcessingARecipientRecordsItWithoutAMember(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->releaseEvents();

        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->later());

        $this->assertEquals([new RecipientProcessed(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), new ContactId(self::ADA), $this->later())], $campaign->releaseEvents());
    }

    public function testProcessingTheLastRecipientRecordsTheEndWithoutAMember(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->dismiss(new ContactId(self::ALAN), null, new MemberId(self::ME), $this->now());
        $campaign->releaseEvents();

        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->later());

        $this->assertEquals([
            new RecipientProcessed(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), new ContactId(self::ADA), $this->later()),
            new CampaignEnded(new AccountId(self::ACCOUNT), null, new CampaignId(self::CAMPAIGN), $this->later()),
        ], $campaign->releaseEvents());
    }

    public function testForgettingTheLastRecipientToHandleRecordsTheEndWithoutAMember(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->dismiss(new ContactId(self::ALAN), null, new MemberId(self::ME), $this->now());
        $campaign->releaseEvents();

        $campaign->forget(new ContactId(self::ADA), $this->later());

        $this->assertEquals([
            new RecipientForgotten(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), new ContactId(self::ADA), $this->later()),
            new CampaignEnded(new AccountId(self::ACCOUNT), null, new CampaignId(self::CAMPAIGN), $this->later()),
        ], $campaign->releaseEvents());
    }

    public function testDismissingTheLastRecipientRecordsTheEndByTheMember(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->dismiss(new ContactId(self::ALAN), null, new MemberId(self::ME), $this->now());
        $campaign->releaseEvents();

        $campaign->dismiss(new ContactId(self::ADA), null, new MemberId(self::ME), $this->later());

        $this->assertEquals([
            new RecipientDismissed(new AccountId(self::ACCOUNT), new MemberId(self::ME), new CampaignId(self::CAMPAIGN), new ContactId(self::ADA), $this->later()),
            new CampaignEnded(new AccountId(self::ACCOUNT), new MemberId(self::ME), new CampaignId(self::CAMPAIGN), $this->later()),
        ], $campaign->releaseEvents());
    }

    public function testProcessingARecipientHandledAlreadyRecordsNothing(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->dismiss(new ContactId(self::ADA), null, new MemberId(self::ME), $this->now());
        $campaign->releaseEvents();

        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->later());

        $this->assertSame([], $campaign->releaseEvents());
    }

    public function testAPreparedCampaignIsADraft(): void
    {
        $this->assertSame(CampaignStatus::Draft, StateOf::the($this->prepared())->object('status', CampaignStatus::class));
    }

    public function testADraftIsRevisedDiscardedFrozenAndCapped(): void
    {
        $this->assertSame([CampaignIntent::ReviseCampaign, CampaignIntent::DiscardCampaign, CampaignIntent::FreezeCampaign, CampaignIntent::SetDailyCap], CampaignPossibilities::given(CampaignStatus::Draft, hasRecipients: false));
    }

    public function testAFrozenCampaignChangesItsRecipientsIsStillRevisedDiscardedAndCappedAndStarts(): void
    {
        $this->assertSame([CampaignIntent::ReviseCampaign, CampaignIntent::DiscardCampaign, CampaignIntent::AddRecipients, CampaignIntent::RemoveRecipient, CampaignIntent::SetDailyCap, CampaignIntent::StartCampaign], CampaignPossibilities::given(CampaignStatus::Frozen, hasRecipients: true));
    }

    public function testAFrozenCampaignItsErasedContactsEmptiedNoLongerStarts(): void
    {
        $this->assertSame([CampaignIntent::ReviseCampaign, CampaignIntent::DiscardCampaign, CampaignIntent::AddRecipients, CampaignIntent::RemoveRecipient, CampaignIntent::SetDailyCap], CampaignPossibilities::given(CampaignStatus::Frozen, hasRecipients: false));
    }

    public function testStartingAFrozenCampaignItsErasedContactsEmptiedIsRefusedForWantOfRecipient(): void
    {
        $campaign = $this->in(CampaignStatus::Frozen);
        $campaign->forget(new ContactId(self::ADA), $this->now());
        $campaign->forget(new ContactId(self::ALAN), $this->now());

        $this->expectExceptionObject(CampaignWithoutRecipient::left());
        $campaign->start(new MemberId(self::ME), $this->now());
    }

    public function testAStartedCampaignIsRunStoppedAndCapped(): void
    {
        $this->assertSame([CampaignIntent::RunCampaign, CampaignIntent::StopCampaign, CampaignIntent::SetDailyCap], CampaignPossibilities::given(CampaignStatus::Started, hasRecipients: true));
    }

    public function testAStoppedCampaignOffersNothing(): void
    {
        $this->assertSame([], CampaignPossibilities::given(CampaignStatus::Stopped, hasRecipients: true));
    }

    public function testAnEndedCampaignOffersNothing(): void
    {
        $this->assertSame([], CampaignPossibilities::given(CampaignStatus::Ended, hasRecipients: true));
    }

    public function testTheDailyCapOfAStartedCampaignChanges(): void
    {
        $campaign = $this->in(CampaignStatus::Started);

        $campaign->setDailyCap(DailyCap::of(30), new MemberId(self::ME), $this->now());

        $this->assertEquals(DailyCap::of(30), StateOf::the($campaign)->objectOrNull('dailyCap', DailyCap::class));
    }

    public function testARecipientProcessedTodayCountsAmongThoseProcessedToday(): void
    {
        $campaign = $this->in(CampaignStatus::Started);

        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());

        $this->assertSame(1, $campaign->processedOnTheDayOf($this->later(), new \DateTimeZone('UTC'), loggedExchanges: []));
    }

    public function testARecipientStillToHandleWithALoggedExchangeTodayCountsAmongThoseProcessedToday(): void
    {
        $campaign = $this->in(CampaignStatus::Started);

        $processedToday = $campaign->processedOnTheDayOf($this->later(), new \DateTimeZone('UTC'), loggedExchanges: [new LoggedExchange(new ContactId(self::ADA), $this->now())]);

        $this->assertSame(1, $processedToday);
    }

    public function testADismissedRecipientWithALoggedExchangeTodayDoesNotCountAmongThoseProcessedToday(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->dismiss(new ContactId(self::ALAN), null, new MemberId(self::ME), $this->now());

        $processedToday = $campaign->processedOnTheDayOf($this->later(), new \DateTimeZone('UTC'), loggedExchanges: [new LoggedExchange(new ContactId(self::ALAN), $this->now())]);

        $this->assertSame(0, $processedToday);
    }

    public function testSettingTheDailyCapTellsWhoSetItAndWhen(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->releaseEvents();

        $campaign->setDailyCap(DailyCap::of(30), new MemberId(self::ME), $this->later());

        $set = $campaign->releaseEvents()[0] ?? null;
        $this->assertInstanceOf(DailyCapSet::class, $set);
        $this->assertEquals([new MemberId(self::ME), $this->later()], [$set->by, $set->occurredAt]);
    }

    public function testDismissingTheLastRecipientToHandleEndsTheCampaign(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Missed, at: $this->now());

        $campaign->dismiss(new ContactId(self::ALAN), 'Parti', new MemberId(self::ME), $this->later());

        $this->assertEquals([CampaignStatus::Ended, $this->later()], [StateOf::the($campaign)->object('status', CampaignStatus::class), StateOf::the($campaign)->objectOrNull('endedAt', \DateTimeImmutable::class)]);
    }

    public function testTheNextRecipientIsTheFirstStillToHandle(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->dismiss(new ContactId(self::ADA), null, new MemberId(self::ME), $this->now());

        $this->assertEquals(new ContactId(self::ALAN), $campaign->nextRecipient(new MemberId(self::ME), exchangedWith: []));
    }

    public function testTheNextRecipientCountsAmongThoseStillToHandle(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());

        $this->assertSame(1, $campaign->stillToHandle(exchangedWith: []));
    }

    public function testTheNextRecipientIsNotOneAnExchangeWasNotedWithMeanwhile(): void
    {
        $campaign = $this->in(CampaignStatus::Started);

        $this->assertEquals(new ContactId(self::ALAN), $campaign->nextRecipient(new MemberId(self::ME), exchangedWith: [new ContactId(self::ADA)]));
    }

    public function testThoseStillToHandleAreNotThoseAnExchangeWasNotedWithMeanwhile(): void
    {
        $campaign = $this->in(CampaignStatus::Started);

        $this->assertSame(1, $campaign->stillToHandle(exchangedWith: [new ContactId(self::ADA)]));
    }

    public function testACampaignWhoseLastRecipientsWereExchangedWithMeanwhileHasNoNextRecipient(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $this->expectExceptionObject(CampaignNotRunning::toRun());

        (void) $campaign->nextRecipient(new MemberId(self::ME), exchangedWith: [new ContactId(self::ADA), new ContactId(self::ALAN)]);
    }

    public function testThePendingRecipientsAreThoseStillToHandle(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->dismiss(new ContactId(self::ADA), null, new MemberId(self::ME), $this->now());

        $this->assertEquals([new ContactId(self::ALAN)], $campaign->pendingRecipients());
    }

    public function testACampaignNotLedHasNoNextRecipient(): void
    {
        $campaign = $this->in(CampaignStatus::Stopped);
        $this->expectExceptionObject(CampaignNotRunning::toRun());

        (void) $campaign->nextRecipient(new MemberId(self::ME), exchangedWith: []);
    }

    public function testProcessingARecipientHandledAlreadyChangesNothing(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->dismiss(new ContactId(self::ADA), null, new MemberId(self::ME), $this->now());

        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Missed, at: $this->now());

        $this->assertEquals([new Recipient(new ContactId(self::ADA), RecipientStatus::Dismissed), Recipient::pending(new ContactId(self::ALAN))], StateOf::the($campaign)->object('recipients', Recipients::class)->recipients);
    }

    public function testAStoppedCampaignProcessesNobody(): void
    {
        $campaign = $this->in(CampaignStatus::Stopped);

        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());

        $this->assertTrue(StateOf::the($campaign)->object('recipients', Recipients::class)->recipients[0]->isPending());
    }

    public function testTheErasureOfTheExchangeOfARecipientReopensAnEndedCampaign(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());
        $campaign->dismiss(new ContactId(self::ALAN), null, new MemberId(self::ME), $this->now());

        $campaign->reopenAfterErasureOf(self::EXCHANGE, $this->later());

        $state = StateOf::the($campaign);
        $this->assertEquals([CampaignStatus::Started, null, $this->later(), Recipient::pending(new ContactId(self::ADA))], [$state->object('status', CampaignStatus::class), $state->objectOrNull('endedAt', \DateTimeImmutable::class), $state->object('modifiedAt', \DateTimeImmutable::class), $state->object('recipients', Recipients::class)->recipients[0]]);
    }

    public function testTheErasureOfAnotherExchangeChangesNothing(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());
        $campaign->dismiss(new ContactId(self::ALAN), null, new MemberId(self::ME), $this->now());

        $campaign->reopenAfterErasureOf(self::OTHER_EXCHANGE, $this->later());

        $state = StateOf::the($campaign);
        $this->assertEquals([CampaignStatus::Ended, $this->now(), $this->now()], [$state->object('status', CampaignStatus::class), $state->objectOrNull('endedAt', \DateTimeImmutable::class), $state->object('modifiedAt', \DateTimeImmutable::class)]);
    }

    public function testARecipientErasedSinceIsNotToHandleAgain(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());
        $campaign->forget(new ContactId(self::ADA), $this->now());

        $campaign->reopenAfterErasureOf(self::EXCHANGE, $this->later());

        $this->assertEquals(new Recipient(new ContactId(self::ADA), RecipientStatus::Processed, erased: true, processedAt: $this->now()), StateOf::the($campaign)->object('recipients', Recipients::class)->recipients[0]);
    }

    public function testAnExchangeGoneWithItsOrganizationLeavesItsRecipientProcessedWithoutIt(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Missed, at: $this->now());

        $campaign->forgetExchangeGoneWithItsOrganization(self::EXCHANGE, $this->now());

        $state = StateOf::the($campaign);
        $this->assertEquals([CampaignStatus::Started, new Recipient(new ContactId(self::ADA), RecipientStatus::Processed, missed: true, processedAt: $this->now())], [$state->object('status', CampaignStatus::class), $state->object('recipients', Recipients::class)->recipients[0]]);
    }

    public function testAStoppedCampaignStaysStoppedWhenItsRecipientIsToHandleAgain(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Missed, at: $this->now());
        $campaign->stop(new MemberId(self::ME), $this->now());

        $campaign->reopenAfterErasureOf(self::EXCHANGE, $this->later());

        $state = StateOf::the($campaign);
        $this->assertEquals([CampaignStatus::Stopped, Recipient::pending(new ContactId(self::ADA))], [$state->object('status', CampaignStatus::class), $state->object('recipients', Recipients::class)->recipients[0]]);
    }

    public function testForgettingAnExchangeGoneWithItsOrganizationRecordsItWithoutAMember(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());
        $campaign->releaseEvents();

        $campaign->forgetExchangeGoneWithItsOrganization(self::EXCHANGE, $this->later());

        $this->assertEquals([new RecipientExchangeForgotten(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), self::EXCHANGE, $this->later())], $campaign->releaseEvents());
    }

    public function testAnExchangeOfNoRecipientGoneWithItsOrganizationRecordsNothing(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());
        $campaign->releaseEvents();

        $campaign->forgetExchangeGoneWithItsOrganization(self::OTHER_EXCHANGE, $this->later());

        $this->assertSame([], $campaign->releaseEvents());
    }

    public function testTheErasureOfAnotherExchangeRecordsNothing(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());
        $campaign->releaseEvents();

        $campaign->reopenAfterErasureOf(self::OTHER_EXCHANGE, $this->later());

        $this->assertSame([], $campaign->releaseEvents());
    }

    public function testTheReopeningInAnEndedCampaignRecordsItsResumptionWithoutAMember(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->dismiss(new ContactId(self::ALAN), null, new MemberId(self::ME), $this->now());
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());
        $campaign->releaseEvents();

        $campaign->reopenAfterErasureOf(self::EXCHANGE, $this->later());

        $this->assertEquals([
            new RecipientReopened(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), self::EXCHANGE, $this->later()),
            new CampaignResumed(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), $this->later()),
        ], $campaign->releaseEvents());
    }

    public function testTheReopeningInAStoppedCampaignRecordsNoResumption(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());
        $campaign->stop(new MemberId(self::ME), $this->now());
        $campaign->releaseEvents();

        $campaign->reopenAfterErasureOf(self::EXCHANGE, $this->later());

        $this->assertEquals([new RecipientReopened(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), self::EXCHANGE, $this->later())], $campaign->releaseEvents());
    }

    public function testTheReopeningRecordsItWithoutAMember(): void
    {
        $campaign = $this->in(CampaignStatus::Started);
        $campaign->process(new ContactId(self::ADA), self::EXCHANGE, RecipientOutcome::Done, at: $this->now());
        $campaign->releaseEvents();

        $campaign->reopenAfterErasureOf(self::EXCHANGE, $this->later());

        $this->assertEquals([new RecipientReopened(new AccountId(self::ACCOUNT), new CampaignId(self::CAMPAIGN), self::EXCHANGE, $this->later())], $campaign->releaseEvents());
    }

    #[DataProvider('offered')]
    public function testAnIntentOfferedRecordsItsEvent(CampaignStatus $status, CampaignIntent $intent, string $event): void
    {
        $campaign = $this->in($status);
        $campaign->releaseEvents();

        $this->exercise($campaign, $intent);

        $expected = match ($event) {
            RecipientDismissed::class => new RecipientDismissed(new AccountId(self::ACCOUNT), new MemberId(self::ME), new CampaignId(self::CAMPAIGN), new ContactId(self::ADA), $this->now()),
            RecipientAdded::class => new RecipientAdded(new AccountId(self::ACCOUNT), new MemberId(self::ME), new CampaignId(self::CAMPAIGN), new ContactId(self::ALAN), $this->now()),
            RecipientRemoved::class => new RecipientRemoved(new AccountId(self::ACCOUNT), new MemberId(self::ME), new CampaignId(self::CAMPAIGN), new ContactId(self::ADA), $this->now()),
            default => new $event(new AccountId(self::ACCOUNT), new MemberId(self::ME), new CampaignId(self::CAMPAIGN), $this->now()),
        };

        $this->assertEquals([$expected], $campaign->releaseEvents());
    }

    /**
     * @return iterable<string, array{CampaignStatus, CampaignIntent, class-string}>
     */
    public static function offered(): iterable
    {
        $events = [
            CampaignIntent::ReviseCampaign->name => CampaignRevised::class,
            CampaignIntent::DiscardCampaign->name => CampaignDiscarded::class,
            CampaignIntent::FreezeCampaign->name => CampaignFrozen::class,
            CampaignIntent::AddRecipients->name => RecipientAdded::class,
            CampaignIntent::RemoveRecipient->name => RecipientRemoved::class,
            CampaignIntent::StartCampaign->name => CampaignStarted::class,
            CampaignIntent::StopCampaign->name => CampaignStopped::class,
            CampaignIntent::RunCampaign->name => RecipientDismissed::class,
            CampaignIntent::SetDailyCap->name => DailyCapSet::class,
        ];

        foreach (CampaignStatus::cases() as $status) {
            foreach (CampaignPossibilities::given($status, hasRecipients: CampaignStatus::Draft !== $status) as $intent) {
                yield $status->value.' '.$intent->name => [$status, $intent, $events[$intent->name]];
            }
        }
    }

    #[DataProvider('notOffered')]
    public function testAnIntentNotOfferedIsRefused(CampaignStatus $status, CampaignIntent $intent): void
    {
        $campaign = $this->in($status);

        $this->expectException(NotPossibleInItsState::class);
        $this->exercise($campaign, $intent);
    }

    /**
     * @return iterable<string, array{CampaignStatus, CampaignIntent}>
     */
    public static function notOffered(): iterable
    {
        foreach (CampaignStatus::cases() as $status) {
            foreach (array_udiff(CampaignIntent::cases(), CampaignPossibilities::given($status, hasRecipients: CampaignStatus::Draft !== $status), static fn (CampaignIntent $one, CampaignIntent $other): int => strcmp($one->name, $other->name)) as $intent) {
                yield $status->value.' '.$intent->name => [$status, $intent];
            }
        }
    }

    public function testRevisingChangesEverythingButItsAuthor(): void
    {
        $campaign = $this->prepared();
        $targeting = Targeting::by(Channel::LinkedIn, ['#IT_SERVICES_FIRM', '#PHP']);
        $message = MessageTemplate::of('Salut {firstName}', null, Channel::LinkedIn);
        $campaign->revise(new CampaignBrief(CampaignName::of('Relance PHP'), $targeting, $message), new MemberId('0190a1c0-0000-7000-8000-000000000009'), $this->now());
        $state = StateOf::the($campaign);

        $this->assertEquals([CampaignName::of('Relance PHP'), $targeting, $message, new MemberId(self::ME)], [$state->object('name', CampaignName::class), $state->object('targeting', Targeting::class), $state->object('message', MessageTemplate::class), $state->object('createdBy', MemberId::class)]);
    }

    public function testFrozenItsSearchIsTheSameWhateverTheOrderOfItsTags(): void
    {
        $campaign = $this->prepared();
        $campaign->revise(new CampaignBrief(CampaignName::of('Relance'), Targeting::by(Channel::Email, ['#IT_SERVICES_FIRM', '#PHP']), MessageTemplate::of('Bonjour', null, Channel::Email)), new MemberId(self::ME), $this->now());
        $campaign->freeze([self::ADA => $this->reachedByEmail('#IT_SERVICES_FIRM', '#PHP')], new MemberId(self::ME), $this->now());

        $campaign->revise(new CampaignBrief(CampaignName::of('Relance PHP'), Targeting::by(Channel::Email, ['#php', '#IT_SERVICES_FIRM']), MessageTemplate::of('Salut', null, Channel::Email)), new MemberId(self::ME), $this->now());

        $this->assertEquals(CampaignName::of('Relance PHP'), StateOf::the($campaign)->object('name', CampaignName::class));
    }

    public function testAddingByTagsRecordsTheChosenTagsAndTheListOfContactsAdded(): void
    {
        $campaign = $this->prepared();
        $campaign->freeze([self::ADA => $this->reachedByEmail('#IT_SERVICES_FIRM')], new MemberId(self::ME), $this->now());
        $campaign->releaseEvents();

        $campaign->addRecipientsCarrying(['#PHP'], [self::ADA => $this->reachedByEmail('#PHP'), self::ALAN => $this->reachedByEmail('#PHP')], new MemberId(self::ME), $this->now());

        $this->assertEquals([new RecipientsAddedByTags(new AccountId(self::ACCOUNT), new MemberId(self::ME), new CampaignId(self::CAMPAIGN), ['#PHP'], [new ContactId(self::ALAN)], $this->now())], $campaign->releaseEvents());
    }

    public function testFreezingKeepsOnlyTheContactsItsSearchFinds(): void
    {
        $campaign = $this->prepared();

        $campaign->freeze([self::ADA => $this->reachedByEmail('#IT_SERVICES_FIRM'), self::ALAN => $this->reachedByEmail('#PHP')], new MemberId(self::ME), $this->now());

        $this->assertTrue($campaign->hasRecipient(new ContactId(self::ADA)));
        $this->assertFalse($campaign->hasRecipient(new ContactId(self::ALAN)));
    }

    private function exercise(Campaign $campaign, CampaignIntent $intent): void
    {
        $me = new MemberId(self::ME);

        match ($intent) {
            CampaignIntent::ReviseCampaign => $campaign->revise(new CampaignBrief(CampaignName::of('Relance'), Targeting::by(Channel::Email, ['#IT_SERVICES_FIRM']), MessageTemplate::of('Bonjour', null, Channel::Email)), $me, $this->now()),
            CampaignIntent::DiscardCampaign => $campaign->discard($me, $this->now()),
            CampaignIntent::FreezeCampaign => $campaign->freeze([self::ADA => $this->reachedByEmail('#IT_SERVICES_FIRM')], $me, $this->now()),
            CampaignIntent::AddRecipients => $campaign->addRecipient(new Candidate(new ContactId(self::ALAN), $this->reachedByEmail(), new Addressee('Alan', 'Turing', 'x', null, null)), $me, $this->now()),
            CampaignIntent::RemoveRecipient => $campaign->removeRecipient(new ContactId(self::ADA), $me, $this->now()),
            CampaignIntent::StartCampaign => $campaign->start($me, $this->now()),
            CampaignIntent::StopCampaign => $campaign->stop($me, $this->now()),
            CampaignIntent::RunCampaign => $campaign->dismiss(new ContactId(self::ADA), null, $me, $this->now()),
            CampaignIntent::SetDailyCap => $campaign->setDailyCap(DailyCap::of(30), $me, $this->now()),
        };
    }

    /** A frozen campaign keeps Ada and Alan, so that one of them can be removed. */
    private function in(CampaignStatus $status): Campaign
    {
        $campaign = $this->prepared();
        $me = new MemberId(self::ME);

        if (CampaignStatus::Draft !== $status) {
            $campaign->freeze([self::ADA => $this->reachedByEmail('#IT_SERVICES_FIRM'), self::ALAN => $this->reachedByEmail('#IT_SERVICES_FIRM')], $me, $this->now());
        }

        if ($status->hasStarted()) {
            $campaign->start($me, $this->now());
        }

        if (CampaignStatus::Stopped === $status) {
            $campaign->stop($me, $this->now());
        }

        if (CampaignStatus::Ended === $status) {
            $campaign->dismiss(new ContactId(self::ADA), null, $me, $this->now());
            $campaign->dismiss(new ContactId(self::ALAN), null, $me, $this->now());
        }

        return $campaign;
    }

    /** A contact of an organization that carries no tag, reached by email. */
    private function reachedByEmail(string ...$own): ContactTags
    {
        return ContactTags::of(array_map(Tag::written(...), array_values($own)), [self::THEIR_ORGANIZATION => []], new Reach(true, false, false, false), []);
    }

    private function prepared(): Campaign
    {
        return Campaign::prepare(
            new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::ME), $this->now()),
            new CampaignId(self::CAMPAIGN),
            new CampaignBrief(CampaignName::of('Relance ESN'), Targeting::by(Channel::Email, ['#IT_SERVICES_FIRM']), MessageTemplate::of('Bonjour {firstName}', 'Une question', Channel::Email)),
        );
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::NOW);
    }

    private function later(): \DateTimeImmutable
    {
        return $this->now()->modify('+1 hour');
    }
}
