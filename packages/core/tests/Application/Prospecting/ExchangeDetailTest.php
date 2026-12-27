<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\AttachmentDetail;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ExchangeDetail;

/**
 * An exchange's detail offers its reader what its state allows at the moment of reading. Only its holder handles a
 * planned exchange. Just after a move, the holder moves it back while its former moment is to come.
 */
final class ExchangeDetailTest extends TestCase
{
    private const string HOLDER = '01890000-0000-7000-8000-000000000001';
    private const string COLLEAGUE = '01890000-0000-7000-8000-000000000002';
    private const string PLANNED_AT = '2026-11-27 10:00 UTC';
    private const string BEFORE = '2026-11-27 09:00 UTC';

    public function testOnceItsTimeHasComeItsHolderMarksItDoneOrMissed(): void
    {
        $this->assertSame(
            ['CorrectText', 'EraseExchange', 'AttachFile', 'RemoveAttachment', 'MarkExchangeDone', 'MarkExchangeMissed', 'MoveExchange', 'CancelExchange'],
            $this->plannedCall()->possibleIntentsFor(self::HOLDER, new \DateTimeImmutable(self::PLANNED_AT)),
        );
    }

    public function testBeforeItsTimeItsHolderOnlyMovesOrCancelsIt(): void
    {
        $this->assertSame(
            ['CorrectText', 'EraseExchange', 'AttachFile', 'RemoveAttachment', 'MoveExchange', 'CancelExchange'],
            $this->plannedCall()->possibleIntentsFor(self::HOLDER, new \DateTimeImmutable(self::BEFORE)),
        );
    }

    public function testAColleagueDoesNotHandleIt(): void
    {
        $this->assertSame(
            ['CorrectText', 'EraseExchange', 'AttachFile', 'RemoveAttachment'],
            $this->plannedCall()->possibleIntentsFor(self::COLLEAGUE, new \DateTimeImmutable(self::PLANNED_AT)),
        );
    }

    public function testJustMovedItsHolderMovesItBackWhileItsFormerMomentIsToCome(): void
    {
        $this->assertSame(
            ['CorrectText', 'EraseExchange', 'AttachFile', 'RemoveAttachment', 'MoveExchange', 'MoveExchangeBack', 'CancelExchange'],
            $this->plannedCall()->possibleIntentsFor(self::HOLDER, new \DateTimeImmutable(self::BEFORE), new \DateTimeImmutable('2026-11-27 09:30 UTC')),
        );
    }

    public function testJustMovedItIsNotMovedBackToAMomentPassed(): void
    {
        $this->assertSame(
            ['CorrectText', 'EraseExchange', 'AttachFile', 'RemoveAttachment', 'MoveExchange', 'CancelExchange'],
            $this->plannedCall()->possibleIntentsFor(self::HOLDER, new \DateTimeImmutable(self::BEFORE), new \DateTimeImmutable(self::BEFORE)),
        );
    }

    public function testItsContactForgottenItIsToRedact(): void
    {
        $this->assertSame(
            ['CorrectExchange', 'CorrectText', 'Redact', 'EraseExchange', 'AttachFile', 'RemoveAttachment'],
            $this->doneEmail(contactPresence: 'forgotten')->possibleIntentsFor(self::HOLDER, new \DateTimeImmutable(self::PLANNED_AT)),
        );
    }

    public function testItsContactForgottenItIsNoLongerToRedactOnceDeclaredSo(): void
    {
        $at = new \DateTimeImmutable(self::PLANNED_AT);

        $this->assertSame(
            ['CorrectExchange', 'CorrectText', 'EraseExchange', 'AttachFile', 'RemoveAttachment'],
            $this->doneEmail(contactPresence: 'forgotten', redactedBy: self::COLLEAGUE, redactedAt: $at)->possibleIntentsFor(self::HOLDER, $at),
        );
    }

    public function testFilesHiddenFromItsReaderStillFillIt(): void
    {
        $this->assertSame(
            ['CorrectExchange', 'CorrectText', 'EraseExchange', 'RemoveAttachment'],
            $this->doneEmail(attachments: array_fill(0, 9, new AttachmentDetail('01890000-0000-7000-8000-000000000050', 'devis.pdf', 1024, 'application/pdf', false)), hiddenAttachments: 1)
                ->possibleIntentsFor(self::HOLDER, new \DateTimeImmutable(self::PLANNED_AT)),
        );
    }

    public function testAMeetingOffersToCorrectItsPlace(): void
    {
        $this->assertSame(
            ['CorrectExchange', 'CorrectText', 'CorrectVenue', 'EraseExchange', 'AttachFile', 'RemoveAttachment'],
            $this->doneEmail(channel: 'meeting')->possibleIntentsFor(self::HOLDER, new \DateTimeImmutable(self::PLANNED_AT)),
        );
    }

    private function plannedCall(): ExchangeDetail
    {
        return $this->detail(channel: 'call', status: 'planned', contactPresence: 'present');
    }

    /**
     * @param list<AttachmentDetail> $attachments
     */
    private function doneEmail(string $channel = 'email', string $contactPresence = 'present', ?string $redactedBy = null, ?\DateTimeImmutable $redactedAt = null, array $attachments = [], int $hiddenAttachments = 0): ExchangeDetail
    {
        return $this->detail($channel, 'done', $contactPresence, $redactedBy, $redactedAt, $attachments, $hiddenAttachments);
    }

    /**
     * @param list<AttachmentDetail> $attachments
     */
    private function detail(string $channel, string $status, string $contactPresence, ?string $redactedBy = null, ?\DateTimeImmutable $redactedAt = null, array $attachments = [], int $hiddenAttachments = 0): ExchangeDetail
    {
        return new ExchangeDetail(
            id: '01890000-0000-7000-8000-000000000010',
            accountId: '01890000-0000-7000-8000-000000000030',
            personId: '01890000-0000-7000-8000-000000000040',
            contactPresence: $contactPresence,
            channel: $channel,
            direction: 'outbound',
            occurredAt: new \DateTimeImmutable(self::PLANNED_AT),
            status: $status,
            canceller: null,
            durationInMinutes: 30,
            text: null,
            place: null,
            link: null,
            linkAwaited: false,
            textFlagged: false,
            textToRedact: false,
            toRedact: false,
            organizationIds: ['01890000-0000-7000-8000-000000000020'],
            createdBy: self::HOLDER,
            createdAt: new \DateTimeImmutable('2026-11-20 09:00 UTC'),
            correctedBy: null,
            correctedAt: null,
            redactedBy: $redactedBy,
            redactedAt: $redactedAt,
            attachments: $attachments,
            hiddenAttachments: $hiddenAttachments,
        );
    }
}
