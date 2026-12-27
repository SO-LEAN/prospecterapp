<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Persistence\ExchangeKeys;
use App\Shared\Persistence\Hydrator;
use App\Shared\Typed;
use PHPUnit\Framework\Attributes\DataProvider;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ExchangeDetail;
use Prospecter\Core\Prospecting\Application\Port\ExchangeDetailRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Attachment;
use Prospecter\Core\Prospecting\Domain\Model\AttachmentId;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\Canceller;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Correspondent;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeIntent;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\RecipientCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\RecipientInCampaign;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The retriever builds the detail from the item the repository wrote, as its reader may read it, with what is
 * to redact and what its state offers: the intentions its state forbids are absent, the exchange refusing
 * them (ADR 0078, 0079, 0088); noted in a campaign, the identity of the campaign (ADR 0145).
 */
class DynamoExchangeDetailRetrieverTest extends ApiTestCase
{
    private const string NOW = '2026-10-18 19:00 UTC';

    private Prospector $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), managesPersonalData: true);
    }

    public function testWithTheRightToManagePersonalDataTheTextAndTheFilesAreRead(): void
    {
        $exchange = $this->withAnAttachment();

        $detail = $this->detailOf($exchange, $this->me);

        $this->assertFalse($detail->textFlagged);
        $this->assertSame(['devis.pdf'], array_column($detail->attachments, 'name'));
        $this->assertSame(0, $detail->hiddenAttachments);
    }

    public function testWithoutTheRightTheTextIsFlaggedAndTheFilesHidden(): void
    {
        $exchange = $this->withAnAttachment();

        $detail = $this->detailOf($exchange, new Prospector(new MemberId(self::newIdentity()), $this->me->accountId));

        $this->assertTrue($detail->textFlagged);
        $this->assertSame([], $detail->attachments);
        $this->assertSame(1, $detail->hiddenAttachments);
    }

    public function testWhileItsContactIsKnownNothingIsToRedact(): void
    {
        $detail = $this->detailOf($this->withAnAttachment(), $this->me);

        $this->assertSame([false, false, 'present'], [$detail->toRedact, $detail->textToRedact, $detail->contactPresence]);
        $this->assertNotContains(ExchangeIntent::Redact->name, $detail->possibleIntentsFor($this->me->id->value, new \DateTimeImmutable(self::NOW)));
    }

    public function testItsContactForgottenItIsToRedactUntilDeclaredSo(): void
    {
        $exchange = $this->withAnAttachment();
        $exchange->forgetItsContact(by: $this->me->id, at: new \DateTimeImmutable(self::NOW));
        $this->exchanges()->save($exchange);

        $forgotten = $this->detailOf($exchange, $this->me);
        $exchange->declareConform(by: $this->me->id, at: new \DateTimeImmutable(self::NOW));
        $this->exchanges()->save($exchange);
        $declared = $this->detailOf($exchange, $this->me);

        $this->assertSame([true, true, true, 'forgotten'], [$forgotten->toRedact, $forgotten->textToRedact, $forgotten->attachments[0]->toRedact, $forgotten->contactPresence]);
        $this->assertContains(ExchangeIntent::Redact->name, $forgotten->possibleIntentsFor($this->me->id->value, new \DateTimeImmutable(self::NOW)));
        $this->assertSame([true, false, $this->me->id->value], [$declared->toRedact, $declared->textToRedact, $declared->redactedBy]);
        $this->assertNotContains(ExchangeIntent::Redact->name, $declared->possibleIntentsFor($this->me->id->value, new \DateTimeImmutable(self::NOW)));
    }

    public function testAFullExchangeOffersNoRoomForAnotherFile(): void
    {
        $exchange = $this->noted();

        foreach (range(1, Exchange::MOST_ATTACHMENTS) as $ignored) {
            $exchange->attach($this->anAttachment(), by: $this->me->id, at: new \DateTimeImmutable(self::NOW));
        }
        $this->exchanges()->save($exchange);

        $this->assertNotContains(ExchangeIntent::AttachFile->name, $this->intentsOf($exchange, $this->me));
        $this->assertContains(ExchangeIntent::AttachFile->name, $this->intentsOf($this->withAnAttachment(), $this->me));
    }

    public function testItsHolderMarksAPlannedExchangeOnceItsTimeHasComeAndMovesOrCancelsItBefore(): void
    {
        $planned = $this->planned('2026-10-20 14:00 UTC');
        $handling = ['MarkExchangeDone', 'MarkExchangeMissed', 'MoveExchange', 'CancelExchange'];

        $this->assertSame(['MoveExchange', 'CancelExchange'], array_values(array_intersect($handling, $this->intentsOf($planned, $this->me))));
        $this->assertSame($handling, array_values(array_intersect($handling, $this->intentsOf($planned, $this->me, '2026-10-20 14:00 UTC'))));
        $this->assertSame([], array_intersect($handling, $this->intentsOf($planned, new Prospector(new MemberId(self::newIdentity()), $this->me->accountId, managesPersonalData: true), '2026-10-20 14:00 UTC')));
    }

    public function testACancelledExchangeTellsWhoCalledItOff(): void
    {
        $planned = $this->planned('2026-10-20 14:00 UTC');
        $planned->cancel(Canceller::Contact, by: $this->me->id, at: new \DateTimeImmutable(self::NOW));
        $this->exchanges()->save($planned);

        $detail = $this->detailOf($planned, $this->me);

        $this->assertSame(['cancelled', 'contact'], [$detail->status, $detail->canceller]);
        $this->assertNotContains('CorrectExchange', $detail->possibleIntentsFor($this->me->id->value, new \DateTimeImmutable(self::NOW)));
    }

    /**
     * Written before the statuses, or done with the fact `missed` before missed was a status.
     */
    #[DataProvider('statusesBeforeMissed')]
    public function testACallNotedMissedBeforeMissedWasAStatusReadsAsMissed(?string $status): void
    {
        $exchange = $this->noted();
        $table = self::tableOf('prospecting');
        $item = self::storedItem($table, ExchangeKeys::exchange($exchange->id()->value), ExchangeKeys::EXCHANGE);
        $document = Typed::document($item['exchange']);
        $facts = ['missed' => true] + Typed::document($document['facts']);
        $table->batch([['exchange' => ['status' => $status, 'facts' => $facts] + $document] + $item]);

        $this->assertSame('missed', $this->detailOf($exchange, $this->me)->status);
        $this->assertSame(ExchangeStatus::Missed, Hydrator::stateOf($this->exchanges()->get($exchange->id()))['status']);
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function statusesBeforeMissed(): iterable
    {
        yield 'without a status' => [null];
        yield 'done' => ['done'];
    }

    public function testAnExchangeWithTheOrganizationItselfGivesItsSheet(): void
    {
        $organization = $this->prospected();

        $organizationItself = $this->detailOf($this->notedWith(new OrganizationCorrespondent($organization->id())), $this->me)->organizationItself;

        $this->assertSame([$organization->id()->value, 'ACME'], [$organizationItself?->id, $organizationItself?->fullName]);
    }

    public function testAnExchangeWithAnOrganizationNoLongerKnownGivesNone(): void
    {
        $this->assertNull($this->detailOf($this->notedWith(new OrganizationCorrespondent(new OrganizationId(self::newIdentity()))), $this->me)->organizationItself);
    }

    public function testAnExchangeWithAContactGivesNoOrganizationItself(): void
    {
        $exchange = $this->notedWith(new ContactCorrespondent(new ContactId(self::newIdentity()), [$this->prospected()->id()]));

        $this->assertNull($this->detailOf($exchange, $this->me)->organizationItself);
    }

    private function prospected(): Organization
    {
        $organization = Organization::prospectedBy(new Gesture($this->me->accountId, $this->me->id, new \DateTimeImmutable(self::NOW)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity('ACME'), new ContactDetails()));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization;
    }

    public function testAnExchangeNotedInACampaignNamesItsCampaign(): void
    {
        $campaign = new CampaignId(self::newIdentity());
        $recipient = new RecipientInCampaign($campaign, new ContactId(self::newIdentity()), Channel::Email, running: true, recipient: true, pending: true);
        $noting = Noting::of($recipient->exchangeFacts(new \DateTimeImmutable('2026-10-10 09:00 UTC'), null), ExchangeStatus::Done);
        $exchange = Exchange::noted(new Gesture($this->me->accountId, $this->me->id, new \DateTimeImmutable(self::NOW)), new ExchangeId(self::newIdentity()), new RecipientCorrespondent($recipient, [new OrganizationId(self::newIdentity())]), $noting);
        $this->exchanges()->save($exchange);

        $this->assertSame($campaign->value, $this->detailOf($exchange, $this->me)->campaignId);
    }

    public function testAnExchangeOfNoCampaignNamesNone(): void
    {
        $this->assertNull($this->detailOf($this->noted(), $this->me)->campaignId);
    }

    private function planned(string $at): Exchange
    {
        $exchange = Exchange::planned(new Gesture($this->me->accountId, $this->me->id, new \DateTimeImmutable(self::NOW)), new ExchangeId(self::newIdentity()), new ContactCorrespondent(new ContactId(self::newIdentity()), [new OrganizationId(self::newIdentity())]), ExchangeFacts::planned(Channel::VideoCall, new \DateTimeImmutable($at), Duration::inMinutes(null), null));
        $this->exchanges()->save($exchange);

        return $exchange;
    }

    private function withAnAttachment(): Exchange
    {
        $exchange = $this->noted();
        $exchange->attach($this->anAttachment(), by: $this->me->id, at: new \DateTimeImmutable(self::NOW));
        $this->exchanges()->save($exchange);

        return $exchange;
    }

    private function noted(): Exchange
    {
        return $this->notedWith(new ContactCorrespondent(new ContactId(self::newIdentity()), [new OrganizationId(self::newIdentity())]));
    }

    private function notedWith(Correspondent $correspondent): Exchange
    {
        $exchange = Exchange::noted(new Gesture($this->me->accountId, $this->me->id, new \DateTimeImmutable(self::NOW)), new ExchangeId(self::newIdentity()), $correspondent, Noting::of(new ExchangeFacts(Channel::Call, Direction::Inbound, new \DateTimeImmutable('2026-10-10 09:00 UTC'), 'Rappeler lundi'), ExchangeStatus::Done));
        $this->exchanges()->save($exchange);

        return $exchange;
    }

    private function anAttachment(): Attachment
    {
        return new Attachment(new AttachmentId(self::newIdentity()), 'devis.pdf', 2048, 'application/pdf', bin2hex(random_bytes(16)));
    }

    private function detailOf(Exchange $exchange, Prospector $reader): ExchangeDetail
    {
        return self::service(ExchangeDetailRetriever::class)->get($exchange->id(), $reader);
    }

    /**
     * @return list<string>
     */
    private function intentsOf(Exchange $exchange, Prospector $reader, string $at = self::NOW): array
    {
        return $this->detailOf($exchange, $reader)->possibleIntentsFor($reader->id->value, new \DateTimeImmutable($at));
    }

    private function exchanges(): ExchangeRepository
    {
        return self::service(ExchangeRepository::class);
    }
}
