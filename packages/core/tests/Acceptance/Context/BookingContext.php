<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Booking\Application\BookingPage\AddInactivePeriod\AddInactivePeriod;
use Prospecter\Core\Booking\Application\BookingPage\ChangeBookingLink\ChangeBookingLink;
use Prospecter\Core\Booking\Application\BookingPage\ChooseSlotDuration\ChooseSlotDuration;
use Prospecter\Core\Booking\Application\BookingPage\CloseBooking\CloseBooking;
use Prospecter\Core\Booking\Application\BookingPage\ConsultMyBookingPage\ConsultMyBookingPage;
use Prospecter\Core\Booking\Application\BookingPage\MyBookingPage;
use Prospecter\Core\Booking\Application\BookingPage\OfferChannels\OfferChannels;
use Prospecter\Core\Booking\Application\BookingPage\OpenBooking\OpenBooking;
use Prospecter\Core\Booking\Application\BookingPage\RemoveInactivePeriod\RemoveInactivePeriod;
use Prospecter\Core\Booking\Application\BookingPage\SetWeeklyWindows\SetWeeklyWindows;
use Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingPage\ConsultPublicBookingPage;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingPage;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;

/**
 * The signed-in member's booking page: when they are bookable, how, and the public link they give (#177).
 */
final class BookingContext implements Context
{
    use SharesTheScenario;

    private const array WEEKDAYS = ['lundi' => 'monday', 'mardi' => 'tuesday', 'mercredi' => 'wednesday', 'jeudi' => 'thursday', 'vendredi' => 'friday', 'samedi' => 'saturday', 'dimanche' => 'sunday'];
    private const array CHANNELS = ['Appel' => 'call', 'Visio' => 'videoCall'];
    private const string BASE62_OF_22 = '/^[0-9A-Za-z]{22}$/';
    private const string FIRST_DAY = '(?<first>\d{2}\/\d{2}\/\d{4})';
    private const string LAST_DAY = '(?<last>\d{2}\/\d{2}\/\d{4})';
    private const int MINUTES_IN_AN_HOUR = 60;

    /** @var array<string, string> the added inactive periods, keyed by their days as the scenario writes them */
    private array $periods = [];
    private ?string $formerCode = null;
    private ?PublicBookingPage $opened = null;

    #[When('je règle mes plages :')]
    public function iSetMyWindows(TableNode $table): void
    {
        $windows = array_map(static fn (array $row): array => ['weekday' => self::WEEKDAYS[$row['jour']], 'from' => $row['de'], 'to' => $row['à']], $table->getHash());
        $this->setWindows($windows, $this->application->readerClock()->getName());
    }

    #[Given('mes plages sont réglées')]
    public function myWindowsAreSet(): void
    {
        $this->setWindows([['weekday' => 'monday', 'from' => '14:00', 'to' => '17:00']], $this->application->readerClock()->getName());
    }

    #[When('/^je règle une plage le (?<day>\w+) de (?<from>\d{1,2}h\d{2}) à (?<to>\d{1,2}h\d{2})$/u')]
    public function iSetAWindow(string $day, string $from, string $to): void
    {
        $this->iSetAWindowInTimeZone($day, $from, $to, $this->application->readerClock()->getName());
    }

    #[When('/^je règle une plage le (?<day>\w+) de (?<from>\d{1,2}h\d{2}) à (?<to>\d{1,2}h\d{2}) à l\'heure de "(?<timeZone>[^"]+)"$/u')]
    public function iSetAWindowInTimeZone(string $day, string $from, string $to, string $timeZone): void
    {
        $this->setWindows([['weekday' => self::WEEKDAYS[$day], 'from' => self::time($from), 'to' => self::time($to)]], $timeZone);
    }

    #[Given('/^ma plage du (?<day>\w+) de (?<from>\d{1,2}h\d{2}) à (?<to>\d{1,2}h\d{2})$/u')]
    public function myWindowIs(string $day, string $from, string $to): void
    {
        $this->iSetAWindow($day, $from, $to);
    }

    #[When('/^je choisis des créneaux de (?<minutes>\d+) minutes$/u')]
    #[Given('/^des créneaux de (?<minutes>\d+) minutes$/u')]
    public function iChooseSlotsOf(int $minutes): void
    {
        $this->application->dispatch(new ChooseSlotDuration($this->me(), $minutes, $this->application->now()));
    }

    #[When('je choisis des créneaux d\'une heure')]
    #[Given('des créneaux d\'une heure')]
    public function iChooseSlotsOfAnHour(): void
    {
        $this->iChooseSlotsOf(self::MINUTES_IN_AN_HOUR);
    }

    /**
     * The slots of the first such day the page offers, written `14h00, 14h30 et 15h00`.
     */
    #[Then('/^ma page propose le (?<day>\w+) (?<times>\d{1,2}h\d{2}(?:(?:, | et )\d{1,2}h\d{2})*)$/u')]
    public function myPageOffersOn(string $day, string $times): void
    {
        $this->someoneOpensMyPublicLink();
        $expected = array_map(self::time(...), preg_split('/, | et /u', $times) ?: []);
        $offeredThatDay = array_values(array_filter($this->slotsOffered(), static fn (string $slot): bool => str_starts_with($slot, $day.' ')));
        $firstDay = substr($offeredThatDay[0] ?? '', 0, -6);
        $slotsOfTheFirstDay = array_filter($offeredThatDay, static fn (string $slot): bool => str_starts_with($slot, $firstDay.' '));

        Expect::same($expected, array_values(array_map(static fn (string $slot): string => substr($slot, -5), $slotsOfTheFirstDay)));
    }

    #[Given('ma page de prise de rendez-vous sans durée choisie')]
    public function myPageWithoutAChosenDuration(): void
    {
        $this->myWindowsAreSet();
    }

    #[Then('/^mes créneaux durent (?<minutes>\d+) minutes(?:, comme aujourd\'hui)?$/u')]
    public function mySlotsLast(int $minutes): void
    {
        Expect::same($minutes, $this->myPage()->slotMinutes);
    }

    #[Then('le refus nomme la durée :minutes')]
    public function theRefusalNamesTheDuration(string $minutes): void
    {
        Expect::same(['minutes' => $minutes], $this->application->refusal()?->context);
    }

    /**
     * The scenario's window ends at 16h30: its last half hour holds no slot of an hour.
     */
    #[Then('la demi-heure qui reste n\'est pas proposée')]
    public function theRemainingHalfHourIsNotOffered(): void
    {
        Expect::same([], array_values(array_filter($this->slotsOffered(), static fn (string $slot): bool => str_ends_with($slot, ' 16:00'))));
    }

    #[When('je règle une plage un jour qui n\'existe pas, :day')]
    public function iSetAWindowOnAnUnknownDay(string $day): void
    {
        $this->setWindows([['weekday' => $day, 'from' => '14:00', 'to' => '17:00']], $this->application->readerClock()->getName());
    }

    #[Then('le refus nomme le jour :day')]
    public function theRefusalNamesTheDay(string $day): void
    {
        Expect::same(['weekday' => $day], $this->application->refusal()?->context);
    }

    #[Then('mes plages sont :')]
    public function myWindowsAre(TableNode $table): void
    {
        $expected = array_map(static fn (array $row): array => ['weekday' => self::WEEKDAYS[$row['jour']], 'from' => $row['de'], 'to' => $row['à']], $table->getHash());
        Expect::same($expected, $this->myPage()->windows);
    }

    #[Then('mes plages sont à l\'heure de :timeZone')]
    public function myWindowsAreInTimeZone(string $timeZone): void
    {
        Expect::same($timeZone, $this->myPage()->timeZone);
    }

    #[Then('je n\'ai aucune plage')]
    public function iHaveNoWindow(): void
    {
        Expect::same([], $this->myPage()->windows);
    }

    #[When('/^j\'ajoute une période inactive du '.self::FIRST_DAY.' au '.self::LAST_DAY.'$/')]
    #[Given('/^j\'ai ajouté une période inactive du '.self::FIRST_DAY.' au '.self::LAST_DAY.'$/')]
    public function iAddAnInactivePeriod(string $first, string $last): void
    {
        $id = $this->application->newIdentity();
        $this->periods[$first.'-'.$last] = $id;
        $this->application->dispatch(new AddInactivePeriod($this->me(), $id, self::day($first), self::day($last), $this->application->now()));
    }

    #[When('/^je retire la période inactive du '.self::FIRST_DAY.' au '.self::LAST_DAY.'$/')]
    public function iRemoveTheInactivePeriod(string $first, string $last): void
    {
        $this->removePeriod($this->periods[$first.'-'.$last]);
    }

    #[When('je retire une période inactive que je n\'ai pas')]
    public function iRemoveAnInactivePeriodIDoNotHave(): void
    {
        $this->removePeriod($this->application->newIdentity());
    }

    #[Then('/^on ne peut pas me réserver du '.self::FIRST_DAY.' au '.self::LAST_DAY.' inclus$/')]
    public function iAmUnavailableFromTo(string $first, string $last): void
    {
        $page = $this->application->bookingPages->get(new MemberId($this->me()));
        for ($day = new \DateTimeImmutable(self::day($first)); $day <= new \DateTimeImmutable(self::day($last)); $day = $day->modify('+1 day')) {
            Expect::that($page->isUnavailableOn($day->format('Y-m-d')), sprintf('Booked on %s', $day->format('Y-m-d')));
        }
    }

    #[Then('/^on peut me réserver le '.self::FIRST_DAY.' et le '.self::LAST_DAY.'$/')]
    public function iAmAvailableOn(string $first, string $last): void
    {
        $page = $this->application->bookingPages->get(new MemberId($this->me()));
        foreach ([$first, $last] as $day) {
            Expect::that(!$page->isUnavailableOn(self::day($day)), sprintf('Unavailable on %s', $day));
        }
    }

    #[Then('je n\'ai aucune période inactive')]
    public function iHaveNoInactivePeriod(): void
    {
        Expect::same([], $this->myPage()->inactivePeriods);
    }

    #[Then('mes périodes inactives sont :')]
    public function myInactivePeriodsAre(TableNode $table): void
    {
        $expected = array_map(static fn (array $row): array => ['firstDay' => self::day($row['du']), 'lastDay' => self::day($row['au'])], $table->getHash());
        $read = array_map(static fn (array $period): array => ['firstDay' => $period['firstDay'], 'lastDay' => $period['lastDay']], $this->myPage()->inactivePeriods);
        Expect::same($expected, $read);
    }

    #[When('je propose les canaux :channels')]
    public function iOfferTheChannels(string $channels): void
    {
        $this->offer(...array_map(static fn (string $label): string => self::CHANNELS[$label], explode(', ', $channels)));
    }

    #[When('je ne propose plus aucun canal')]
    public function iOfferNoChannel(): void
    {
        $this->offer();
    }

    #[When('je propose un canal que Prospecter ne connaît pas, :channel')]
    public function iOfferAnUnknownChannel(string $channel): void
    {
        $this->offer($channel);
    }

    #[Then('le refus nomme le canal :channel')]
    public function theRefusalNamesTheChannel(string $channel): void
    {
        Expect::same(['channel' => $channel], $this->application->refusal()?->context);
    }

    #[Then('mes canaux proposés sont :channels')]
    public function myChannelsAre(string $channels): void
    {
        Expect::same(array_map(static fn (string $label): string => self::CHANNELS[$label], explode(', ', $channels)), $this->myPage()->channels);
    }

    #[Then('je ne propose aucun canal')]
    public function iOfferNoChannelAtAll(): void
    {
        Expect::same([], $this->myPage()->channels);
    }

    #[When('j\'active ma prise de rendez-vous, en proposant l\'appel et la visio')]
    #[Given('ma prise de rendez-vous est active')]
    public function iOpenOfferingCallAndVideoCall(): void
    {
        $this->offer('call', 'videoCall');
        $this->open();
    }

    #[Given('ma prise de rendez-vous est active, en proposant la visio')]
    public function iOpenOfferingVideoCall(): void
    {
        $this->offer('videoCall');
        $this->open();
    }

    #[When('j\'active ma prise de rendez-vous sans proposer ni l\'appel ni la visio')]
    public function iOpenOfferingNothing(): void
    {
        $this->offer();
        $this->open();
    }

    #[When('je l\'active à nouveau')]
    public function iOpenAgain(): void
    {
        $this->formerCode = $this->myPage()->code;
        $this->open();
    }

    #[When('je la coupe')]
    #[Given('je l\'ai coupée')]
    public function iClose(): void
    {
        $this->application->dispatch(new CloseBooking($this->me(), $this->application->now()));
    }

    #[When('je change de lien')]
    public function iChangeTheLink(): void
    {
        $this->formerCode = $this->myPage()->code;
        $this->application->dispatch(new ChangeBookingLink($this->me(), $this->application->newBookingCode(), $this->application->now()));
    }

    #[Then('mon lien de prise de rendez-vous est actif')]
    public function myBookingIsOpen(): void
    {
        Expect::that($this->myPage()->open, 'The booking page is closed');
    }

    #[Then('la prise de rendez-vous de :name est coupée')]
    public function theBookingOfIsClosed(string $name): void
    {
        Expect::that(!Expect::present($this->application->bookingPages->find($this->scenario->memberIdOf($name)), sprintf('%s has no booking page', $name))->isOpen(), sprintf('The booking page of %s is open', $name));
    }

    #[Then(':name n\'a pas de page de prise de rendez-vous')]
    public function hasNoBookingPage(string $name): void
    {
        Expect::same(null, $this->application->bookingPages->find($this->scenario->memberIdOf($name)));
    }

    #[Then('mon lien de prise de rendez-vous est coupé')]
    public function myBookingIsClosed(): void
    {
        Expect::that(!$this->myPage()->open, 'The booking page is open');
    }

    #[Then('j\'ai un lien public, à un code aléatoire')]
    public function iHaveAPublicLink(): void
    {
        Expect::that(1 === preg_match(self::BASE62_OF_22, $this->myPage()->code ?? ''), sprintf('Not 22 random characters of base 62: %s', $this->myPage()->code ?? 'none'));
        Expect::same($this->application->lastBookingCode(), $this->myPage()->code);
    }

    #[Then('je n\'ai pas encore de lien public')]
    public function iHaveNoPublicLinkYet(): void
    {
        Expect::same(null, $this->myPage()->code);
    }

    #[Then('mon agenda est connecté')]
    public function myCalendarIsConnected(): void
    {
        Expect::that($this->myPage()->calendarConnected, 'The calendar is not connected');
    }

    #[Then('mon agenda n\'est pas connecté')]
    public function myCalendarIsNotConnected(): void
    {
        Expect::that(!$this->myPage()->calendarConnected, 'The calendar is connected');
    }

    #[Then('mon lien de prise de rendez-vous est suspendu')]
    public function myLinkIsSuspended(): void
    {
        Expect::that($this->myPage()->suspended, 'My link is not suspended');
    }

    #[Then('mon lien de prise de rendez-vous n\'est pas suspendu')]
    public function myLinkIsNotSuspended(): void
    {
        Expect::that(!$this->myPage()->suspended, 'My link is suspended');
    }

    #[Then('mes réglages sont gardés')]
    public function mySettingsAreKept(): void
    {
        $page = $this->myPage();
        Expect::same([['weekday' => 'monday', 'from' => '14:00', 'to' => '17:00']], $page->windows);
        Expect::same(['call', 'videoCall'], $page->channels);
        Expect::that(null !== $page->code, 'The link is lost');
    }

    #[Then('mon lien public est le même qu\'avant')]
    public function myPublicLinkIsTheSame(): void
    {
        Expect::same($this->formerCode, $this->myPage()->code);
    }

    #[When('on ouvre mon lien public')]
    public function someoneOpensMyPublicLink(): void
    {
        $this->opened = $this->application->consultPublicBookingPage(new ConsultPublicBookingPage($this->myPage()->code ?? '', $this->application->now()));
    }

    #[When('on ouvre le lien public :code')]
    public function someoneOpensThePublicLink(string $code): void
    {
        $this->opened = $this->application->consultPublicBookingPage(new ConsultPublicBookingPage($code, $this->application->now()));
    }

    #[Then('il propose mes créneaux')]
    #[Then('le nouveau propose mes créneaux')]
    public function myPublicLinkOffersMySlots(): void
    {
        $this->someoneOpensMyPublicLink();
        Expect::that(true === $this->opened?->open, 'The public link offers nothing');
    }

    #[Then('il ne propose aucun créneau')]
    #[Then('mon lien public ne propose plus aucun créneau')]
    public function myPublicLinkOffersNothing(): void
    {
        $this->someoneOpensMyPublicLink();
        Expect::that(false === $this->opened?->open, 'The public link still offers slots');
    }

    #[Then('ses premiers créneaux sont :')]
    public function itsFirstSlotsAre(TableNode $table): void
    {
        $expected = array_map(static fn (array $row): string => $row[0], $table->getRows());
        Expect::same($expected, array_slice($this->slotsOffered(), 0, count($expected)));
    }

    #[Then('/^aucun créneau n\'est le '.self::FIRST_DAY.'$/')]
    public function noSlotIsOn(string $first): void
    {
        $onThatDay = array_filter($this->slotsOffered(), static fn (string $slot): bool => str_contains($slot, $first));
        Expect::same([], array_values($onThatDay));
    }

    #[Then('/^le dernier créneau est le (?<slot>\w+ \d{2}\/\d{2}\/\d{4} à \d{1,2}h\d{2})$/u')]
    public function theLastSlotIs(string $slot): void
    {
        $offered = $this->slotsOffered();
        Expect::same(str_replace([' à ', 'h'], [' ', ':'], $slot), end($offered));
    }

    #[Then('/^le '.self::FIRST_DAY.' montre les créneaux (?<times>.+)$/u')]
    public function theDayShowsTheSlots(string $first, string $times): void
    {
        $expected = array_map(self::time(...), preg_split('/, | et /u', $times) ?: []);
        Expect::same($expected, array_map(static fn (array $slot): string => new \DateTimeImmutable($slot['start'])->format('H:i'), $this->slotsOn($first)));
    }

    #[Then('/^le créneau du '.self::FIRST_DAY.' à (?<time>\d{1,2}h\d{2}) est pris$/u')]
    public function theSlotIsTaken(string $first, string $time): void
    {
        Expect::same(true, $this->slotAt($first, $time)['taken'] ?? null);
    }

    #[Then('/^le créneau du '.self::FIRST_DAY.' à (?<time>\d{1,2}h\d{2}) dit seulement qu\'il est pris$/u')]
    public function theSlotSaysOnlyThatItIsTaken(string $first, string $time): void
    {
        $start = new \DateTimeImmutable(sprintf('%s %s', self::day($first), self::time($time)), $this->application->readerClock());
        Expect::same(['start' => $start->format(\DATE_ATOM), 'taken' => true], $this->slotAt($first, $time));
    }

    #[Then('/^le créneau du '.self::FIRST_DAY.' à (?<time>\d{1,2}h\d{2}) est libre$/u')]
    public function theSlotIsFree(string $first, string $time): void
    {
        Expect::same(false, $this->slotAt($first, $time)['taken'] ?? null);
    }

    #[When('on ouvre l\'ancien lien')]
    public function someoneOpensTheFormerLink(): void
    {
        $this->someoneOpensThePublicLink($this->formerCode ?? '');
    }

    #[Then('il ne montre rien, sans dire pourquoi')]
    public function itShowsNothingWithoutSayingWhy(): void
    {
        Expect::same(get_object_vars(PublicBookingPage::unavailable()), null === $this->opened ? null : get_object_vars($this->opened));
    }

    #[Then('il présente :name de :organization, avec la photo :picture')]
    public function itPresents(string $name, string $organization, string $picture): void
    {
        $host = $this->opened?->host;
        Expect::same([$name, $organization, $picture], [trim(sprintf('%s %s', $host?->firstName, $host?->lastName)), $host?->organization, $host?->pictureUrl]);
    }

    #[Then('il montre le logo :logo')]
    public function itShowsTheLogo(string $logo): void
    {
        Expect::same($logo, $this->opened?->host?->organizationLogoUrl);
    }

    #[Then('il montre l\'organisation :organization, sans logo')]
    public function itShowsTheOrganizationWithoutLogo(string $organization): void
    {
        $host = $this->opened?->host;
        Expect::same([$organization, null], [$host?->organization, $host?->organizationLogoUrl]);
    }

    #[Then('ses créneaux sont à l\'heure de :timeZone')]
    public function itsSlotsAreInTimeZone(string $timeZone): void
    {
        Expect::same($timeZone, $this->opened?->timeZone);
    }

    #[Then('ses créneaux durent :minutes minutes')]
    public function itsSlotsLast(int $minutes): void
    {
        Expect::same($minutes, $this->opened?->slotMinutes);
    }

    #[Then('il propose la visio seulement')]
    public function itOffersTheVideoCallOnly(): void
    {
        Expect::same(['videoCall'], $this->opened?->channels);
    }

    #[Then('l\'ancien lien ne mène plus à rien')]
    public function theFormerLinkLeadsNowhere(): void
    {
        $this->someoneOpensTheFormerLink();
        $this->itShowsNothingWithoutSayingWhy();
    }

    /**
     * @return list<string> each slot written as the scenarios do, `mardi 24/11/2026 09:00`, on the host's clock
     */
    private function slotsOffered(): array
    {
        $weekdays = array_flip(self::WEEKDAYS);
        $slots = array_column(array_merge(...array_map(static fn (array $day): array => $day['slots'], $this->opened->days ?? [])), 'start');

        return array_map(static fn (string $slot): string => sprintf('%s %s', $weekdays[strtolower(new \DateTimeImmutable($slot)->format('l'))], new \DateTimeImmutable($slot)->format('d/m/Y H:i')), $slots);
    }

    /**
     * @return list<array{start: string, taken: bool}> the slots of the day the scenario writes, `24/11/2026`
     */
    private function slotsOn(string $first): array
    {
        $day = array_find($this->opened->days ?? [], static fn (array $day): bool => $day['day'] === self::day($first));

        return $day['slots'] ?? [];
    }

    /**
     * @return ?array{start: string, taken: bool}
     */
    private function slotAt(string $first, string $time): ?array
    {
        return array_find($this->slotsOn($first), static fn (array $slot): bool => new \DateTimeImmutable($slot['start'])->format('H:i') === self::time($time));
    }

    /**
     * @param list<array{weekday: string, from: string, to: string}> $windows
     */
    private function setWindows(array $windows, string $timeZone): void
    {
        $this->application->dispatch(new SetWeeklyWindows($this->me(), $windows, $timeZone, $this->application->now()));
    }

    private function removePeriod(string $id): void
    {
        $this->application->dispatch(new RemoveInactivePeriod($this->me(), $id, $this->application->now()));
    }

    private function offer(string ...$channels): void
    {
        $this->application->dispatch(new OfferChannels($this->me(), array_values($channels), $this->application->now()));
    }

    private function open(): void
    {
        $this->application->dispatch(new OpenBooking($this->me(), $this->application->newBookingCode(), $this->application->now()));
    }

    private function myPage(): MyBookingPage
    {
        return $this->application->consultMyBookingPage(new ConsultMyBookingPage($this->me(), $this->application->readerClock()->getName(), $this->application->now()))
            ?? throw new \LogicException(sprintf('My booking page was refused: %s', $this->application->refusal()?->getMessage()));
    }

    private function me(): string
    {
        return $this->application->signedIn();
    }

    private static function time(string $french): string
    {
        return sprintf('%05s', str_replace('h', ':', $french));
    }

    private static function day(string $french): string
    {
        return (\DateTimeImmutable::createFromFormat('!d/m/Y', $french) ?: throw new \LogicException(sprintf('Not a day: %s', $french)))->format('Y-m-d');
    }
}
