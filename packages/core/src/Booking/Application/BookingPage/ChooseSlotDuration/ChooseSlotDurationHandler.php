<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\BookingPage\ChooseSlotDuration;

use Prospecter\Core\Booking\Application\BookingPage\BookingPages;
use Prospecter\Core\Booking\Domain\Model\SlotDuration;
use Prospecter\Core\Booking\Domain\Repository\BookingPageRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ChooseSlotDurationHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private BookingPages $bookingPages,
        private BookingPageRepository $pages,
        private Events $events,
    ) {
    }

    public function __invoke(ChooseSlotDuration $command): void
    {
        $page = $this->bookingPages->of(new MemberId($command->memberId), $command->executedAt);
        $page->chooseSlotDuration(self::durationOf($command->minutes), $command->executedAt);
        $this->pages->save($page);
        $this->publishWhatHappenedTo($page);
    }

    private static function durationOf(int $minutes): SlotDuration
    {
        return SlotDuration::tryFrom($minutes) ?? throw BusinessRuleViolation::because('Slots last 15, 30 or 60 minutes', 'minutes', context: ['minutes' => (string) $minutes]);
    }
}
