<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Booking\Application\Port\PublicBookingPageRetriever;
use Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingPage\BookingSchedule;
use Prospecter\Core\Booking\Domain\Model\Channel;
use Prospecter\Core\Booking\Domain\Model\HostTimeZone;
use Prospecter\Core\Booking\Domain\Model\InactivePeriod;
use Prospecter\Core\Booking\Domain\Model\OfferedChannels;
use Prospecter\Core\Booking\Domain\Model\SlotDuration;
use Prospecter\Core\Booking\Domain\Model\WeeklyWindows;
use Prospecter\Core\Booking\Domain\Model\Window;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Stands in for the DynamoDB retriever in the scenarios. It finds the page that a code currently leads to, and reads it
 * without its getters.
 */
final readonly class InMemoryPublicBookingPageRetriever implements PublicBookingPageRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function byCode(string $code): ?BookingSchedule
    {
        $page = $this->database->bookingPageAt($code);
        if (null === $page) {
            return null;
        }
        $state = StateOf::the($page);
        /** @var MemberId $host */
        $host = $state->object('host', MemberId::class);
        /** @var AccountId $accountId */
        $accountId = $state->object('accountId', AccountId::class);
        /** @var OfferedChannels $channels */
        $channels = $state->object('channels', OfferedChannels::class);
        /** @var WeeklyWindows $windows */
        $windows = $state->object('windows', WeeklyWindows::class);
        /** @var ?HostTimeZone $timeZone */
        $timeZone = $state->objectOrNull('timeZone', HostTimeZone::class);
        /** @var array<string, InactivePeriod> $periods */
        $periods = $state->value('inactivePeriods');
        /** @var SlotDuration $slotDuration */
        $slotDuration = $state->object('slotDuration', SlotDuration::class);

        return new BookingSchedule(
            $host->value,
            $accountId->value,
            $state->bool('open'),
            array_map(static fn (Channel $channel): string => $channel->value, $channels->channels),
            array_map(static fn (Window $window): array => ['weekday' => $window->weekday->value, 'from' => $window->from->text(), 'to' => $window->to->text()], $windows->windows),
            $timeZone?->name,
            array_values(array_map(static fn (InactivePeriod $period): array => ['id' => $period->id->value, 'firstDay' => $period->firstDay, 'lastDay' => $period->lastDay], $periods)),
            $slotDuration->value,
        );
    }
}
