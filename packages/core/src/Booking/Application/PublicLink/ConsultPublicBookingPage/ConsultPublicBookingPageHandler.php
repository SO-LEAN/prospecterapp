<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingPage;

use Prospecter\Core\Booking\Application\Port\PublicBookingPageRetriever;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingPage;
use Prospecter\Core\Booking\Application\PublicLink\PublicHost;
use Prospecter\Core\Booking\Domain\Model\Availability;
use Prospecter\Core\Booking\Domain\Model\BookableDay;
use Prospecter\Core\Booking\Domain\Model\HostTimeZone;
use Prospecter\Core\Booking\Domain\Model\InactivePeriod;
use Prospecter\Core\Booking\Domain\Model\InactivePeriodId;
use Prospecter\Core\Booking\Domain\Model\Slot;
use Prospecter\Core\Booking\Domain\Model\SlotDuration;
use Prospecter\Core\Booking\Domain\Model\WallClockTime;
use Prospecter\Core\Booking\Domain\Model\Weekday;
use Prospecter\Core\Booking\Domain\Model\WeeklyWindows;
use Prospecter\Core\Booking\Domain\Model\Window;
use Prospecter\Core\Booking\Domain\Rule\Slots;
use Prospecter\Core\Booking\Domain\Service\BusyPeriods;
use Prospecter\Core\Booking\Domain\Service\HostHolidays;
use Prospecter\Core\Booking\Domain\Service\HostIdentities;
use Prospecter\Core\Booking\Domain\Service\LinkAvailability;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultPublicBookingPageHandler implements QueryHandler
{
    /**
     * A page whose windows were never set has no clock yet. It has no slot, whatever the clock.
     */
    private const string NO_CLOCK_YET = 'UTC';

    public function __construct(
        private PublicBookingPageRetriever $pages,
        private BusyPeriods $busyPeriods,
        private LinkAvailability $links,
        private HostIdentities $hosts,
        private HostHolidays $holidays,
    ) {
    }

    public function __invoke(ConsultPublicBookingPage $query, ConsultPublicBookingPageOutput $output): void
    {
        $schedule = $this->pages->byCode($query->code);
        if (null === $schedule || !$this->links->offersSlots($schedule->open, new MemberId($schedule->host))) {
            $output->present(PublicBookingPage::unavailable());

            return;
        }

        $output->present(new PublicBookingPage(true, $this->hostOf($schedule), $schedule->channels, $schedule->timeZone, $this->daysOf($schedule, $query->at), $schedule->slotMinutes));
    }

    private function hostOf(BookingSchedule $schedule): PublicHost
    {
        $identity = $this->hosts->identityOf(new MemberId($schedule->host));

        return new PublicHost($identity->firstName, $identity->lastName, $identity->pictureUrl, $identity->organization, $identity->organizationLogoUrl);
    }

    /**
     * @return list<array{day: string, slots: list<array{start: string, taken: bool}>}>
     */
    private function daysOf(BookingSchedule $schedule, \DateTimeImmutable $at): array
    {
        $busyPeriods = $this->busyPeriods->of(new AccountId($schedule->accountId), new MemberId($schedule->host), $at);
        $days = Slots::given(self::availabilityOf($schedule, $this->holidays->ahead(new MemberId($schedule->host), $at)), $busyPeriods, $at);

        return array_map(static fn (BookableDay $day): array => ['day' => $day->day, 'slots' => array_map(static fn (Slot $slot): array => ['start' => $slot->start->format(\DATE_ATOM), 'taken' => $slot->taken], $day->slots)], $days);
    }

    /**
     * @param list<string> $publicHolidays
     */
    private static function availabilityOf(BookingSchedule $schedule, array $publicHolidays): Availability
    {
        return new Availability(
            new WeeklyWindows(...array_map(static fn (array $window): Window => new Window(Weekday::from($window['weekday']), WallClockTime::at($window['from'], 'from'), WallClockTime::at($window['to'], 'to')), $schedule->windows)),
            new HostTimeZone($schedule->timeZone ?? self::NO_CLOCK_YET),
            array_map(static fn (array $period): InactivePeriod => new InactivePeriod(new InactivePeriodId($period['id']), $period['firstDay'], $period['lastDay']), $schedule->inactivePeriods),
            SlotDuration::from($schedule->slotMinutes),
            $publicHolidays,
        );
    }
}
