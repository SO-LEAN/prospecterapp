<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Booking\BookingCard;
use App\Booking\Persistence\BookingKeys;
use App\Shared\Typed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Booking\Application\Port\AppointmentRetriever;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\AppointmentResponse;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;
use Tests\App\Double\GoogleDouble;
use Tests\App\Double\InMemoryBookingCards;

/**
 * My booking page, mine only whatever my role (ADR 0148, 0151): my windows, my inactive periods, my channels, opened
 * only with Google connected, closed, its link changed; and the page a link leads to, read without signing in. The
 * clock of the tests says it is 2026-10-15 09:00 UTC.
 */
#[Group('api')]
class BookingApiTest extends ApiTestCase
{
    use ReadsResources;

    private const string CODE_OF_GOOGLE = 'a-code-of-google';
    private const string BASE62_OF_22 = '/^[0-9A-Za-z]{22}$/';
    private const int OPENINGS_OF_A_LINK_A_MINUTE = 30;
    private const string A_CODE = 'AbCdEfGhIjKlMnOpQrStUv';
    private const string ANOTHER_CODE = 'ZyXwVuTsRqPoNmLkJiHgFe';
    /**
     * Beyond the 2 KB a key of the table holds: the table, asked, would refuse it.
     */
    private const int LENGTH_OF_AN_OVERSIZED_CODE = 3000;
    private const int LONGEST_CODE = 64;
    private const string FRIDAY_MORNING = '2026-10-16T09:00:00+02:00';
    private const array NOTHING_SHOWN = ['open' => false, 'host' => null, 'channels' => [], 'timeZone' => null, 'days' => [], 'slotMinutes' => null];

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
    }

    #[DataProvider('members')]
    public function testEveryMemberReadsTheirPageNeverSetClosedAndEmpty(string $member, Role ...$roles): void
    {
        $this->login([] === $roles ? $member : $this->aMemberOfTheFixtures($member, ...$roles));

        $page = $this->requestJson('GET', '/api/me/booking-page?timeZone=Europe/Paris');

        $this->assertResponseIsSuccessful();
        $this->assertSame([false, [], null, [], [], null, false, 15], [$page['open'], $page['windows'], $page['timeZone'], $page['inactivePeriods'], $page['channels'], $page['code'], $page['calendarConnected'], $page['slotMinutes']]);
        $this->assertSame(['self', 'setWindows', 'addInactivePeriod', 'offerChannels', 'chooseSlotDuration', 'open'], array_keys(self::recordAt($page, '_links')));
        $this->assertSame(['href' => '/api/me/booking-page/opening', 'method' => 'POST'], self::valueAt($page, '_links', 'open'));
    }

    /**
     * @return iterable<string, list<mixed>>
     */
    public static function members(): iterable
    {
        yield 'a prospector with the personal data' => ['prospector-user'];
        yield 'a prospector without the personal data' => ['assistant-user'];
        yield 'an administrator' => ['administrator', ...Role::cases()];
    }

    #[DataProvider('members')]
    public function testEveryMemberSetsTheirPageAndOpensItWithGoogleConnected(string $member, Role ...$roles): void
    {
        $this->login([] === $roles ? $member : $this->aMemberOfTheFixtures($member, ...$roles));
        $this->connectGoogle();

        $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'monday', 'from' => '14:00', 'to' => '17:00'], ['weekday' => 'thursday', 'from' => '09:00', 'to' => '12:00']]]);
        $this->assertResponseIsSuccessful();
        $this->requestJson('PATCH', '/api/me/booking-page/channels', ['channels' => ['call', 'videoCall']]);
        $this->assertResponseIsSuccessful();
        $page = $this->requestJson('POST', '/api/me/booking-page/opening');

        $this->assertResponseIsSuccessful();
        $this->assertTrue($page['open']);
        $this->assertTrue($page['calendarConnected']);
        $this->assertSame([['weekday' => 'monday', 'from' => '14:00', 'to' => '17:00'], ['weekday' => 'thursday', 'from' => '09:00', 'to' => '12:00']], $page['windows']);
        $this->assertSame('Europe/Paris', $page['timeZone']);
        $this->assertSame(['call', 'videoCall'], $page['channels']);
        $this->assertMatchesRegularExpression(self::BASE62_OF_22, self::stringAt($page, 'code'));
        $this->assertSame(['self', 'setWindows', 'addInactivePeriod', 'offerChannels', 'chooseSlotDuration', 'close', 'changeLink'], array_keys(self::recordAt($page, '_links')));
    }

    #[DataProvider('members')]
    public function testEveryMemberAddsAndRemovesAPeriodClosesTheirPageAndChangesItsLink(string $member, Role ...$roles): void
    {
        $this->login([] === $roles ? $member : $this->aMemberOfTheFixtures($member, ...$roles));
        $this->connectGoogle();
        $this->requestJson('PATCH', '/api/me/booking-page/channels', ['channels' => ['videoCall']]);
        $former = self::stringAt($this->requestJson('POST', '/api/me/booking-page/opening'), 'code');

        $period = self::recordAt($this->requestJson('POST', '/api/me/booking-page/inactive-periods', ['firstDay' => '2026-12-21', 'lastDay' => '2027-01-04']), 'inactivePeriods', 0);
        $this->assertResponseStatusCodeSame(201);
        $this->assertSame([], self::valueAt($this->requestJson('DELETE', self::stringAt($period, '_links', 'remove', 'href')), 'inactivePeriods'));
        $this->assertResponseIsSuccessful();
        $this->assertFalse(self::valueAt($this->requestJson('DELETE', '/api/me/booking-page/opening'), 'open'));
        $this->assertResponseIsSuccessful();
        $changed = $this->requestJson('POST', '/api/me/booking-page/link');

        $this->assertResponseIsSuccessful();
        $this->assertNotSame($former, $changed['code']);
        $this->assertSame(['self', 'setWindows', 'addInactivePeriod', 'offerChannels', 'chooseSlotDuration', 'open', 'changeLink'], array_keys(self::recordAt($changed, '_links')));
    }

    public function testAPageWithoutLinkDoesNotChangeIt(): void
    {
        $this->login();

        $problem = $this->requestJson('POST', '/api/me/booking-page/link');

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame('bookingPageWithoutLink', $problem['reason']);
    }

    public function testASignedInMemberReadsAPublicPageToo(): void
    {
        $assistant = $this->bearerOf('assistant-user');
        $code = $this->anOpenPage();

        $this->signInWith($assistant);

        $page = $this->requestJson('GET', '/api/booking-pages/'.$code);
        $this->assertTrue($page['open']);
        $this->assertSame(['call', 'videoCall'], $page['channels']);
    }

    public function testAPublicPageOffersTheFreeSlotsOfTomorrowOnTheClockOfItsHost(): void
    {
        $code = $this->anOpenPage();
        $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'friday', 'from' => '09:00', 'to' => '09:30']]]);

        $this->signOut();
        $page = $this->requestJson('GET', '/api/booking-pages/'.$code);

        $this->assertCount(14, self::arrayAt($page, 'days'));
        $this->assertSame(['day' => '2026-10-16', 'slots' => [self::free('2026-10-16T09:00:00+02:00'), self::free('2026-10-16T09:15:00+02:00')]], self::valueAt($page, 'days', 0));
    }

    public function testAPublicPageSaysWhoItsHostIsAndOnWhichClock(): void
    {
        $code = $this->anOpenPage();
        $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'friday', 'from' => '09:00', 'to' => '09:30']]]);

        $this->signOut();
        $page = $this->requestJson('GET', '/api/booking-pages/'.$code);

        $this->assertSame(['firstName' => 'Camille', 'lastName' => 'Martin', 'picture' => null, 'organization' => 'SOLEAN IT', 'organizationLogo' => null], $page['host']);
        $this->assertSame('Europe/Paris', $page['timeZone']);
    }

    public function testAPublicPageShowsItsHostsPicture(): void
    {
        $code = $this->anOpenPage();
        $picture = self::recordAt($this->uploadImage('/api/me/picture'), 'picture');

        $this->signOut();
        $page = $this->requestJson('GET', '/api/booking-pages/'.$code);

        $this->assertSame($picture, self::recordAt($page, 'host', 'picture'));
    }

    public function testAPublicPageShowsTheLogoOfItsHostsAccount(): void
    {
        $administrator = $this->bearerOf($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $code = $this->anOpenPage();

        $this->signInWith($administrator);
        $logo = self::recordAt($this->uploadImage('/api/me/organization/logo'), 'organization', 'logo');

        $this->signOut();
        $page = $this->requestJson('GET', '/api/booking-pages/'.$code);

        $this->assertSame($logo, self::recordAt($page, 'host', 'organizationLogo'));
    }

    public function testASlotWhereItsHostPlannedAnExchangeIsTakenAndSaysNothingElse(): void
    {
        $code = $this->anOpenPage();
        $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'friday', 'from' => '09:00', 'to' => '09:30']]]);
        $organization = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
        $this->requestJson('POST', '/api/organizations/'.$organization.'/upcoming-exchanges', ['exchange' => ['channel' => 'call', 'occurredAt' => '2026-10-16T07:00:00+00:00', 'durationInMinutes' => 15]]);
        $this->assertResponseIsSuccessful();

        $this->signOut();
        $page = $this->requestJson('GET', '/api/booking-pages/'.$code);

        $this->assertSame([['start' => '2026-10-16T09:00:00+02:00', 'taken' => true], ['start' => '2026-10-16T09:15:00+02:00', 'taken' => false]], self::valueAt($page, 'days', 0, 'slots'));
    }

    public function testIChooseSlotsOfHalfAnHourAndMyPublicLinkOffersThem(): void
    {
        $code = $this->anOpenPage();
        $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'friday', 'from' => '09:00', 'to' => '10:00']]]);

        $mine = $this->requestJson('PATCH', '/api/me/booking-page/slot-duration', ['minutes' => 30]);

        $this->assertResponseIsSuccessful();
        $this->assertSame(30, $mine['slotMinutes']);
        $this->signOut();
        $page = $this->requestJson('GET', '/api/booking-pages/'.$code);
        $this->assertSame([30, [self::free('2026-10-16T09:00:00+02:00'), self::free('2026-10-16T09:30:00+02:00')]], [$page['slotMinutes'], self::valueAt($page, 'days', 0, 'slots')]);
    }

    public function testADurationOffTheListIsRefused(): void
    {
        $this->login();

        $problem = $this->requestJson('PATCH', '/api/me/booking-page/slot-duration', ['minutes' => 20]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['minutes', 'The value you selected is not a valid choice.', ['{{ value }}' => '20', '{{ choices }}' => '15, 30, 60']], [self::valueAt($problem, 'violations', 0, 'propertyPath'), self::valueAt($problem, 'violations', 0, 'title'), self::valueAt($problem, 'violations', 0, 'parameters')]);
    }

    public function testAPageWrittenBeforeTheDurationsCutsItsWindowsBy15Minutes(): void
    {
        $code = $this->anOpenPageOnFridayMorning();
        $this->writtenBeforeTheDurations($this->memberIdOf('prospector-user'));

        $mine = $this->requestJson('GET', '/api/me/booking-page');
        $this->signOut();
        $page = $this->requestJson('GET', '/api/booking-pages/'.$code);

        $this->assertSame([15, 15, [self::free('2026-10-16T09:00:00+02:00'), self::free('2026-10-16T09:15:00+02:00')]], [$mine['slotMinutes'], $page['slotMinutes'], self::valueAt($page, 'days', 0, 'slots')]);
    }

    public function testMyPageIsMineOnly(): void
    {
        $assistant = $this->bearerOf('assistant-user');
        $this->login();
        $this->requestJson('PATCH', '/api/me/booking-page/channels', ['channels' => ['call']]);

        $this->signInWith($assistant);
        $theirs = $this->requestJson('GET', '/api/me/booking-page');

        $this->assertSame([], $theirs['channels']);
    }

    public function testWithoutGoogleConnectedMyPageDoesNotOpen(): void
    {
        $this->login();
        $this->requestJson('PATCH', '/api/me/booking-page/channels', ['channels' => ['call']]);

        $problem = $this->requestJson('POST', '/api/me/booking-page/opening');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('noConnectedCalendar', $problem['reason']);
    }

    public function testTwoWindowsOnADayAreKeptInTheOrderOfTheirHours(): void
    {
        $this->login();

        $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'monday', 'from' => '18:00', 'to' => '20:00'], ['weekday' => 'monday', 'from' => '12:00', 'to' => '14:00']]]);
        $this->assertResponseIsSuccessful();
        $page = $this->requestJson('GET', '/api/me/booking-page');

        $this->assertSame([['weekday' => 'monday', 'from' => '12:00', 'to' => '14:00'], ['weekday' => 'monday', 'from' => '18:00', 'to' => '20:00']], $page['windows']);
    }

    public function testAWindowTooShortIsRefused(): void
    {
        $this->login();

        $problem = $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'monday', 'from' => '14:00', 'to' => '14:10']]]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['windowTooShort', ['minutes' => '15']], [$problem['reason'], self::valueAt($problem, 'violations', 0, 'context')]);
    }

    public function testIAddAnInactivePeriodThenRemoveIt(): void
    {
        $this->login();

        $added = $this->requestJson('POST', '/api/me/booking-page/inactive-periods', ['firstDay' => '2026-12-21', 'lastDay' => '2027-01-04']);
        $this->assertResponseStatusCodeSame(201);
        $period = self::recordAt($added, 'inactivePeriods', 0);
        $this->assertSame(['2026-12-21', '2027-01-04'], [$period['firstDay'], $period['lastDay']]);
        $this->assertSame('DELETE', self::valueAt($period, '_links', 'remove', 'method'));

        $removed = $this->requestJson(self::stringAt($period, '_links', 'remove', 'method'), self::stringAt($period, '_links', 'remove', 'href'));

        $this->assertResponseIsSuccessful();
        $this->assertSame([], $removed['inactivePeriods']);
    }

    public function testAnInactivePeriodIDoNotHaveIsNotFound(): void
    {
        $this->login();

        $problem = $this->requestJson('DELETE', '/api/me/booking-page/inactive-periods/'.self::newIdentity());

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownInactivePeriod', $problem['reason']);
    }

    public function testAnInactivePeriodEndingBeforeItStartsIsRefused(): void
    {
        $this->login();

        $problem = $this->requestJson('POST', '/api/me/booking-page/inactive-periods', ['firstDay' => '2027-01-04', 'lastDay' => '2026-12-21']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('periodEndsBeforeItStarts', $problem['reason']);
    }

    public function testMyOpenPageIsReadWithoutSigningInAndOffersNothingOnceClosed(): void
    {
        $code = $this->anOpenPage();
        $me = $this->currentBearer();

        $this->signOut();
        $public = $this->requestJson('GET', '/api/booking-pages/'.$code);
        $this->assertResponseIsSuccessful();
        $this->assertTrue($public['open']);

        $this->signInWith($me);
        $closed = $this->requestJson('DELETE', '/api/me/booking-page/opening');
        $this->assertResponseIsSuccessful();
        $this->assertFalse($closed['open']);
        $this->assertSame($code, $closed['code']);

        $this->signOut();
        $this->assertSame(self::NOTHING_SHOWN, $this->requestJson('GET', '/api/booking-pages/'.$code));
    }

    public function testMyFormerLinkShowsNothingOnceChanged(): void
    {
        $former = $this->anOpenPage();

        $changed = $this->requestJson('POST', '/api/me/booking-page/link');
        $this->assertResponseIsSuccessful();
        $this->assertNotSame($former, $changed['code']);

        $this->signOut();
        $this->assertSame(self::NOTHING_SHOWN, $this->requestJson('GET', '/api/booking-pages/'.$former));
        $this->assertResponseIsSuccessful();
        $this->requestJson('GET', '/api/booking-pages/'.self::stringAt($changed, 'code'));
        $this->assertResponseIsSuccessful();
    }

    #[Group('core-rule')]
    public function testALinkNobodyDrewShowsNothingAsAClosedOne(): void
    {
        $page = $this->requestJson('GET', '/api/booking-pages/AbCdEfGhIjKlMnOpQrStUv');

        $this->assertResponseIsSuccessful();
        $this->assertSame(self::NOTHING_SHOWN, $page);
    }

    public function testALinkCutShortShowsNothingAsAClosedOne(): void
    {
        $page = $this->requestJson('GET', '/api/booking-pages/'.substr(self::A_CODE, 0, -2));

        $this->assertResponseIsSuccessful();
        $this->assertSame(self::NOTHING_SHOWN, $page);
    }

    public function testALinkWhoseCodeIsOversizedShowsNothingAsAClosedOne(): void
    {
        $page = $this->requestJson('GET', '/api/booking-pages/'.str_repeat('A', self::LENGTH_OF_AN_OVERSIZED_CODE));

        $this->assertResponseIsSuccessful();
        $this->assertSame(self::NOTHING_SHOWN, $page);
    }

    public function testALinkWhoseCodeIsOversizedIsNeverCounted(): void
    {
        $justOversized = str_repeat('A', self::LONGEST_CODE + 1);
        foreach (range(1, self::OPENINGS_OF_A_LINK_A_MINUTE) as $opening) {
            $this->requestJson('GET', '/api/booking-pages/'.$justOversized);
        }

        $page = $this->requestJson('GET', '/api/booking-pages/'.$justOversized);

        $this->assertResponseIsSuccessful();
        $this->assertSame(self::NOTHING_SHOWN, $page);
    }

    public function testALinkWhoseCodeIsTheLongestIsCounted(): void
    {
        $theLongest = str_repeat('A', self::LONGEST_CODE);
        foreach (range(1, self::OPENINGS_OF_A_LINK_A_MINUTE) as $opening) {
            $this->requestJson('GET', '/api/booking-pages/'.$theLongest);
        }

        $this->requestJson('GET', '/api/booking-pages/'.$theLongest);

        $this->assertResponseStatusCodeSame(429);
    }

    public function testMyOpenPageIsSuspendedOnceGoogleIsDisconnected(): void
    {
        $this->anOpenPage();
        $this->assertFalse(self::valueAt($this->requestJson('GET', '/api/me/booking-page'), 'suspended'));

        $this->requestJson('DELETE', '/api/me/connections/google');

        $this->assertTrue(self::valueAt($this->requestJson('GET', '/api/me/booking-page'), 'suspended'));
    }

    public function testWithoutGoogleConnectedAPublicPageShowsNothing(): void
    {
        $code = $this->anOpenPage();
        $this->requestJson('DELETE', '/api/me/connections/google');

        $this->signOut();

        $this->assertSame(self::NOTHING_SHOWN, $this->requestJson('GET', '/api/booking-pages/'.$code));
    }

    public function testALinkOpenedTooOftenIsRefusedForAWhileAnotherLinkNot(): void
    {
        foreach (range(1, self::OPENINGS_OF_A_LINK_A_MINUTE) as $opening) {
            $this->requestJson('GET', '/api/booking-pages/'.self::A_CODE);
        }

        $problem = $this->requestJson('GET', '/api/booking-pages/'.self::A_CODE);

        $this->assertResponseStatusCodeSame(429);
        $this->assertSame('tooManyRequests', $problem['reason']);
        $this->assertResponseHasHeader('Retry-After');
        $this->assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        $this->requestJson('GET', '/api/booking-pages/'.self::ANOTHER_CODE);
        $this->assertResponseIsSuccessful();
    }

    public function testAPublicPageIsKeptAShortWhile(): void
    {
        $this->requestJson('GET', '/api/booking-pages/'.self::A_CODE);

        $this->assertSame('max-age=30, public', $this->client->getResponse()->headers->get('Cache-Control'));
    }

    public function testAnyoneBooksAFreeSlotWithoutSigningInAndItsHostHasItPlannedWithAContactToAttach(): void
    {
        $code = $this->anOpenPageOnFridayMorning();
        $me = $this->currentBearer();

        $this->signOut();
        $booked = $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking(['subject' => 'Mission data en mars']));
        $this->assertResponseStatusCodeSame(201);
        $this->assertSame(['slot' => self::FRIDAY_MORNING, 'channel' => 'videoCall', 'email' => 'ada@acme.fr'], $booked);
        $this->assertSame([self::taken('2026-10-16T09:00:00+02:00'), self::free('2026-10-16T09:15:00+02:00')], self::valueAt($this->requestJson('GET', '/api/booking-pages/'.$code), 'days', 0, 'slots'));

        $this->signInWith($me);
        $exchange = self::recordAt($this->requestJson('GET', '/api/me/calendar?from=2026-10-16T00:00:00%2B02:00&to=2026-10-17T00:00:00%2B02:00'), 'items', 0);
        $planned = self::recordAt($exchange, 'exchange');
        $this->assertSame(
            ['videoCall', '2026-10-16T07:00:00+00:00', 15, 'Mission data en mars', true, true, 'Ada Lovelace'],
            [$planned['channel'], $planned['occurredAt'], $planned['durationInMinutes'], $planned['text'], $planned['contactToAttach'], $planned['bookedByLink'], self::valueAt($exchange, 'interlocutor', 'name')],
        );
        $this->assertTrue(self::valueAt($this->requestJson('GET', '/api/exchanges/'.self::stringAt($exchange, 'exchange', 'id')), 'bookedByLink'));
    }

    public function testTheLinkOfAMemberWithoutThePersonalDataRightShowsNothing(): void
    {
        $this->login('assistant-user');
        $this->connectGoogle();
        $this->requestJson('PATCH', '/api/me/booking-page/channels', ['channels' => ['call']]);
        $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'friday', 'from' => '09:00', 'to' => '09:30']]]);
        $code = self::stringAt($this->requestJson('POST', '/api/me/booking-page/opening'), 'code');

        $this->signOut();

        $this->assertSame(self::NOTHING_SHOWN, $this->requestJson('GET', '/api/booking-pages/'.$code));
    }

    public function testTheLinkOfAMemberWithoutThePersonalDataRightBooksNothing(): void
    {
        $this->login('assistant-user');
        $this->connectGoogle();
        $this->requestJson('PATCH', '/api/me/booking-page/channels', ['channels' => ['videoCall']]);
        $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'friday', 'from' => '09:00', 'to' => '09:30']]]);
        $code = self::stringAt($this->requestJson('POST', '/api/me/booking-page/opening'), 'code');

        $this->signOut();
        $problem = $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('bookingUnavailable', $problem['reason']);
    }

    public function testAPreviewRobotReadsTheHostsCardOnAnOpenLink(): void
    {
        $code = $this->anOpenPage();

        $this->signOut();
        $tags = $this->previewTagsOf('/booking/'.$code);

        $this->assertResponseHeaderSame('Content-Type', 'text/html; charset=UTF-8');
        $this->assertSame([
            'lang' => 'fr',
            'title' => 'Prendre rendez-vous avec Camille Martin · SOLEAN IT',
            'link' => 'https://front.test.prospecter.io/booking/'.$code,
            'og:title' => 'Prendre rendez-vous avec Camille Martin · SOLEAN IT',
            'og:description' => '15 min, en visio ou par téléphone',
            'og:type' => 'website',
            'og:site_name' => 'Prospecter',
            'og:locale' => 'fr_FR',
            'og:url' => 'https://front.test.prospecter.io/booking/'.$code,
            'og:image' => self::service(InMemoryBookingCards::class)->urlOf(new BookingCard('Camille Martin', 'CM', 'SOLEAN IT', '15 min', 'Visio · Téléphone', null, null)),
            'og:image:width' => '1200',
            'og:image:height' => '630',
            'og:image:alt' => 'Prendre rendez-vous avec Camille Martin · SOLEAN IT, 15 min, en visio ou par téléphone',
            'twitter:card' => 'summary_large_image',
        ], $tags);
    }

    public function testTheCardOfAHostReadingEnglishIsInEnglish(): void
    {
        $code = $this->anOpenPage();
        $this->requestJson('PUT', '/api/me/language', ['language' => 'en']);

        $this->signOut();
        $tags = $this->previewTagsOf('/booking/'.$code);

        $this->assertSame([
            'lang' => 'en',
            'title' => 'Book time with Camille Martin · SOLEAN IT',
            'link' => 'https://front.test.prospecter.io/booking/'.$code,
            'og:title' => 'Book time with Camille Martin · SOLEAN IT',
            'og:description' => '15 min, by video call or by phone',
            'og:type' => 'website',
            'og:site_name' => 'Prospecter',
            'og:locale' => 'en_US',
            'og:url' => 'https://front.test.prospecter.io/booking/'.$code,
            'og:image' => self::service(InMemoryBookingCards::class)->urlOf(new BookingCard('Camille Martin', 'CM', 'SOLEAN IT', '15 min', 'Video call · Phone', null, null)),
            'og:image:width' => '1200',
            'og:image:height' => '630',
            'og:image:alt' => 'Book time with Camille Martin · SOLEAN IT, 15 min, by video call or by phone',
            'twitter:card' => 'summary_large_image',
        ], $tags);
    }

    public function testAPreviewRobotReadsTheSiteCardOnAClosedLink(): void
    {
        $code = $this->anOpenPage();
        $this->requestJson('DELETE', '/api/me/booking-page/opening');

        $this->signOut();

        $this->assertSame(self::siteTagsOf('/booking/'.$code), $this->previewTagsOf('/booking/'.$code));
    }

    public function testAPreviewRobotReadsTheSiteCardOnALinkNobodyDrew(): void
    {
        $this->assertSame(self::siteTagsOf('/booking/'.self::A_CODE), $this->previewTagsOf('/booking/'.self::A_CODE));
    }

    public function testAPreviewRobotReadsTheSiteCardOnAnOversizedLink(): void
    {
        $oversized = str_repeat('A', self::LENGTH_OF_AN_OVERSIZED_CODE);

        $this->assertSame(self::siteTagsOf('/booking/'.$oversized), $this->previewTagsOf('/booking/'.$oversized));
    }

    public function testTheCardOfAHostOfferingOneChannelNamesIt(): void
    {
        $code = $this->anOpenPage();
        $this->requestJson('PATCH', '/api/me/booking-page/channels', ['channels' => ['call']]);

        $this->signOut();
        $tags = $this->previewTagsOf('/booking/'.$code);

        $this->assertSame('15 min, par téléphone', $tags['og:description']);
        $this->assertSame(self::service(InMemoryBookingCards::class)->urlOf(new BookingCard('Camille Martin', 'CM', 'SOLEAN IT', '15 min', 'Téléphone', null, null)), $tags['og:image']);
    }

    public function testTheCardShowsTheHostsPictureAndTheirAccountsLogo(): void
    {
        $administrator = $this->bearerOf($this->aMemberOfTheFixtures('administrator', Role::User, Role::Admin));
        $code = $this->anOpenPage();
        $picture = self::stringAt($this->uploadImage('/api/me/picture'), 'picture', 'url');
        $this->signInWith($administrator);
        $logo = self::stringAt($this->uploadImage('/api/me/organization/logo'), 'organization', 'logo', 'url');

        $this->signOut();
        $tags = $this->previewTagsOf('/booking/'.$code);

        $this->assertSame(self::service(InMemoryBookingCards::class)->urlOf(new BookingCard('Camille Martin', 'CM', 'SOLEAN IT', '15 min', 'Visio · Téléphone', $picture, $logo)), $tags['og:image']);
    }

    public function testTheCardsPictureChangesWithTheHostsPhoto(): void
    {
        $code = $this->anOpenPage();
        $me = $this->currentBearer();
        $this->signOut();
        $before = $this->previewTagsOf('/booking/'.$code)['og:image'];

        $this->signInWith($me);
        $this->uploadImage('/api/me/picture');
        $this->signOut();

        $this->assertNotSame($before, $this->previewTagsOf('/booking/'.$code)['og:image']);
    }

    public function testACardIsKeptFiveMinutes(): void
    {
        $this->previewTagsOf('/booking/'.self::A_CODE);

        $this->assertSame('max-age=300, public', $this->client->getResponse()->headers->get('Cache-Control'));
    }

    public function testACardReadTooOftenIsRefusedForAWhile(): void
    {
        foreach (range(1, self::OPENINGS_OF_A_LINK_A_MINUTE) as $reading) {
            $this->previewTagsOf('/booking/'.self::A_CODE);
        }

        $problem = $this->requestJson('GET', '/booking/'.self::A_CODE);

        $this->assertResponseStatusCodeSame(429);
        $this->assertSame('tooManyRequests', $problem['reason']);
        $this->assertResponseHasHeader('Retry-After');
        $this->assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
    }

    public function testABookingKeepsTheLanguageItWasMadeIn(): void
    {
        $code = $this->anOpenPageOnFridayMorning();
        $me = $this->currentBearer();
        $this->signOut();

        $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking(['language' => 'en']));

        $this->assertResponseStatusCodeSame(201);
        $this->signInWith($me);
        $exchange = self::stringAt($this->requestJson('GET', '/api/me/calendar?from=2026-10-16T00:00:00%2B02:00&to=2026-10-17T00:00:00%2B02:00'), 'items', 0, 'exchange', 'id');
        $this->assertSame(['en'], array_map(static fn (AppointmentResponse $appointment): ?string => $appointment->language, self::service(AppointmentRetriever::class)->ofIds([new AppointmentId($exchange)])));
    }

    public function testABookingInALanguageNotOfferedIsRefused(): void
    {
        $code = $this->anOpenPageOnFridayMorning();
        $this->signOut();

        $problem = $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking(['language' => 'de']));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['languageNotOffered', ['language' => 'de']], [$problem['reason'], self::valueAt($problem, 'violations', 0, 'context')]);
    }

    public function testASlotJustTakenIsRefused(): void
    {
        $code = $this->anOpenPageOnFridayMorning();
        $this->signOut();
        $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking(['email' => 'grace@acme.fr']));

        $problem = $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('slotNotFree', $problem['reason']);
    }

    #[Group('core-rule')]
    public function testASecondAppointmentToComeOfAnEmailIsRefusedSayingWhenTheFirstIs(): void
    {
        $code = $this->anOpenPageOnFridayMorning();
        $this->signOut();
        $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking());

        $problem = $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking(['slot' => '2026-10-16T09:15:00+02:00', 'email' => 'ADA@acme.fr']));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['alreadyBooked', ['appointment' => self::FRIDAY_MORNING]], [$problem['reason'], self::valueAt($problem, 'violations', 0, 'context')]);
    }

    #[Group('core-rule')]
    public function testABookerLeavingOutTheirPhoneIsRefused(): void
    {
        $code = $this->anOpenPageOnFridayMorning();
        $this->signOut();

        $problem = $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking(['phone' => '']));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('incompleteBooker', $problem['reason']);
    }

    /**
     * @param array<string, string> $robot
     */
    #[DataProvider('robots')]
    public function testAFormARobotFilledBooksNothingWithoutSayingSo(array $robot): void
    {
        $code = $this->anOpenPageOnFridayMorning();
        $this->signOut();

        $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking($robot));

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame([self::free('2026-10-16T09:00:00+02:00'), self::free('2026-10-16T09:15:00+02:00')], self::valueAt($this->requestJson('GET', '/api/booking-pages/'.$code), 'days', 0, 'slots'));
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function robots(): iterable
    {
        yield 'the trap filled' => [['website' => 'https://spam.example']];
        yield 'filled at once' => [['formShownAt' => '2026-10-15T08:59:59+00:00']];
    }

    public function testTheMomentTheFormWasShownIsReadAsABrowserWritesIt(): void
    {
        $code = $this->anOpenPageOnFridayMorning();
        $this->signOut();

        $this->requestJson('POST', '/api/booking-pages/'.$code.'/appointments', $this->booking(['formShownAt' => '2026-10-15T08:58:00.000Z']));

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame([self::taken('2026-10-16T09:00:00+02:00'), self::free('2026-10-16T09:15:00+02:00')], self::valueAt($this->requestJson('GET', '/api/booking-pages/'.$code), 'days', 0, 'slots'));
    }

    public function testABookingCountsAmongTheRequestsOfItsLink(): void
    {
        foreach (range(1, self::OPENINGS_OF_A_LINK_A_MINUTE) as $opening) {
            $this->requestJson('GET', '/api/booking-pages/'.self::A_CODE);
        }

        $this->requestJson('POST', '/api/booking-pages/'.self::A_CODE.'/appointments', $this->booking());

        $this->assertResponseStatusCodeSame(429);
    }

    /**
     * @return array{start: string, taken: bool}
     */
    private static function free(string $start): array
    {
        return ['start' => $start, 'taken' => false];
    }

    /**
     * @return array{start: string, taken: bool}
     */
    private static function taken(string $start): array
    {
        return ['start' => $start, 'taken' => true];
    }

    private function anOpenPage(): string
    {
        $this->login();
        $this->connectGoogle();
        $this->requestJson('PATCH', '/api/me/booking-page/channels', ['channels' => ['call', 'videoCall']]);

        return self::stringAt($this->requestJson('POST', '/api/me/booking-page/opening'), 'code');
    }

    private function anOpenPageOnFridayMorning(): string
    {
        $code = $this->anOpenPage();
        $this->requestJson('PATCH', '/api/me/booking-page/windows', ['timeZone' => 'Europe/Paris', 'windows' => [['weekday' => 'friday', 'from' => '09:00', 'to' => '09:30']]]);

        return $code;
    }

    /**
     * @param array<string, string> $changed
     *
     * @return array<string, string>
     */
    private function booking(array $changed = []): array
    {
        return [
            'slot' => self::FRIDAY_MORNING,
            'channel' => 'videoCall',
            'firstName' => 'Ada',
            'lastName' => 'Lovelace',
            'phone' => '06 12 34 56 78',
            'email' => 'ada@acme.fr',
            'formShownAt' => '2026-10-15T08:58:00+00:00',
            ...$changed,
        ];
    }

    private function writtenBeforeTheDurations(string $host): void
    {
        $item = self::storedItem(self::tableOf('booking'), BookingKeys::page($host), BookingKeys::PAGE);
        $document = Typed::document($item['page']);
        unset($document['slotMinutes']);
        self::tableOf('booking')->batch([['page' => $document] + $item]);
    }

    /**
     * The site card's tags, as `index.html` gives them, on the link's address.
     *
     * @return array<string, string>
     */
    private static function siteTagsOf(string $path): array
    {
        return [
            'lang' => 'fr',
            'title' => 'Prospecter',
            'link' => 'https://front.test.prospecter.io'.$path,
            'og:title' => 'Prospecter',
            'og:description' => 'Vos prospects, vos échanges et vos rendez-vous, au même endroit.',
            'og:type' => 'website',
            'og:site_name' => 'Prospecter',
            'og:locale' => 'fr_FR',
            'og:url' => 'https://front.test.prospecter.io'.$path,
            'og:image' => 'https://front.test.prospecter.io/site-card.png',
            'og:image:width' => '1200',
            'og:image:height' => '630',
            'og:image:alt' => 'Prospecter : vos prospects, vos échanges et vos rendez-vous, au même endroit.',
            'twitter:card' => 'summary_large_image',
        ];
    }

    /**
     * The page a preview robot reads: its language, its title, its link to the SPA's page, and its Open Graph and
     * Twitter tags by their name.
     *
     * @return array<string, string>
     */
    private function previewTagsOf(string $uri): array
    {
        $page = $this->client->request('GET', $uri, server: ['HTTP_USER_AGENT' => 'LinkedInBot/1.0']);
        $this->assertResponseIsSuccessful();

        $tags = ['lang' => Typed::string($page->filterXPath('//html')->attr('lang')), 'title' => $page->filterXPath('//title')->text(), 'link' => Typed::string($page->filterXPath('//body//a')->attr('href'))];
        foreach ($page->filterXPath('//meta[@property or @name]') as $meta) {
            \assert($meta instanceof \DOMElement);
            $tags[$meta->getAttribute('property') ?: $meta->getAttribute('name')] = $meta->getAttribute('content');
        }

        return $tags;
    }

    private function signOut(): void
    {
        $this->signInWith('');
    }

    /**
     * The kernel kept between the requests of a test (the double of Google keeps what it granted), the clock checking
     * the tokens stays at its first request: a member signs in again with a token taken before it, never a new one,
     * whose moment of issue would come after that clock.
     */
    private function signInWith(string $authorization): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', $authorization);
    }

    /**
     * The token of a member, taken before the first request of the test.
     */
    private function bearerOf(string $reference): string
    {
        $this->login($reference);

        return $this->currentBearer();
    }

    private function currentBearer(): string
    {
        return Typed::string($this->client->getServerParameter('HTTP_AUTHORIZATION'));
    }

    private function connectGoogle(): void
    {
        parse_str((string) parse_url(self::stringAt($this->requestJson('POST', '/api/me/connections/google/authorizations'), 'address'), \PHP_URL_QUERY), $query);
        self::service(GoogleDouble::class)->grants(self::CODE_OF_GOOGLE, 'michel@exemple.fr', 'a-refresh-token-'.Typed::string($query['state']));
        $this->requestJson('POST', '/api/me/connections/google', ['code' => self::CODE_OF_GOOGLE, 'state' => $query['state']]);
        $this->assertResponseStatusCodeSame(201);
    }
}
