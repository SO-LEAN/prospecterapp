<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\BookingPage\CloseTheRemovedHostsBooking;

use Prospecter\Core\Booking\Domain\Repository\BookingPageRepository;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Closes the booking of a host removed from their account. Their settings stay. A host without a page, or whose page is
 * already closed, leaves nothing to do.
 */
final readonly class CloseTheRemovedHostsBookingHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(private BookingPageRepository $pages, private Events $events)
    {
    }

    public function __invoke(CloseTheRemovedHostsBooking $command): void
    {
        $page = $this->pages->find(new MemberId($command->hostId));

        if (null !== $page && $page->isOpen()) {
            $page->close($command->executedAt);
            $this->pages->save($page);
            $this->publishWhatHappenedTo($page);
        }
    }
}
