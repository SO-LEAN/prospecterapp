<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\ContactMeetingPlace;
use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\MeetingPlace;
use Prospecter\Core\Prospecting\Domain\Exception\ContactToAttachOfAnother;

/**
 * Until a contact is attached, only the member who met them asks where to meet them (ADR 0146).
 */
final class ContactMeetingPlaceTest extends TestCase
{
    private const string HOLDER = '01890000-0000-7000-8000-000000000001';
    private const string COLLEAGUE = '01890000-0000-7000-8000-000000000002';

    public function testAnAttachedContactsPlaceIsGivenToAnyMember(): void
    {
        $place = self::place();

        self::assertSame($place, new ContactMeetingPlace($place)->placeFor(self::COLLEAGUE));
    }

    public function testTheHolderOfAContactToAttachIsGivenNoPlace(): void
    {
        self::assertNull(new ContactMeetingPlace(null, self::HOLDER)->placeFor(self::HOLDER));
    }

    public function testAnotherMemberIsRefusedAContactToAttachsPlace(): void
    {
        $this->expectExceptionObject(ContactToAttachOfAnother::untilAttached());

        $_ = new ContactMeetingPlace(null, self::HOLDER)->placeFor(self::COLLEAGUE);
    }

    private static function place(): MeetingPlace
    {
        return new MeetingPlace('01890000-0000-7000-8000-000000000003', '1 rue de la Paix', '75002', 'Paris', 'France');
    }
}
