<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;

/**
 * An exchange in a timeline offers its reader what its state allows at the moment of reading. Only its holder handles
 * a planned exchange.
 */
final class ExchangeInTimelineTest extends TestCase
{
    private const string HOLDER = '01890000-0000-7000-8000-000000000001';
    private const string COLLEAGUE = '01890000-0000-7000-8000-000000000002';
    private const string PLANNED_AT = '2026-11-27 10:00 UTC';

    public function testOnceItsTimeHasComeItsHolderMarksItDoneOrMissed(): void
    {
        $this->assertSame(
            ['CorrectText', 'EraseExchange', 'AttachFile', 'RemoveAttachment', 'MarkExchangeDone', 'MarkExchangeMissed', 'MoveExchange', 'CancelExchange'],
            $this->plannedCall()->possibleIntentsFor(self::HOLDER, new \DateTimeImmutable('2026-11-27 11:00 UTC')),
        );
    }

    public function testItsTimeHasComeAtItsMoment(): void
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
            $this->plannedCall()->possibleIntentsFor(self::HOLDER, new \DateTimeImmutable('2026-11-27 09:00 UTC')),
        );
    }

    public function testAColleagueDoesNotHandleIt(): void
    {
        $this->assertSame(
            ['CorrectText', 'EraseExchange', 'AttachFile', 'RemoveAttachment'],
            $this->plannedCall()->possibleIntentsFor(self::COLLEAGUE, new \DateTimeImmutable('2026-11-27 11:00 UTC')),
        );
    }

    private function plannedCall(): ExchangeInTimeline
    {
        return new ExchangeInTimeline(
            id: '01890000-0000-7000-8000-000000000010',
            personId: null,
            contactPresence: null,
            channel: 'call',
            direction: 'outbound',
            occurredAt: new \DateTimeImmutable(self::PLANNED_AT),
            status: 'planned',
            canceller: null,
            durationInMinutes: 30,
            text: null,
            place: null,
            link: null,
            textFlagged: false,
            textToRedact: false,
            toRedact: false,
            organizationIds: ['01890000-0000-7000-8000-000000000020'],
            attachmentCount: 0,
            withAContactToAttach: false,
            holderId: self::HOLDER,
        );
    }
}
