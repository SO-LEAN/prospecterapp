<?php

declare(strict_types=1);

namespace App\Booking;

use App\Booking\Resource\BookingPageResource;
use App\Shared\Links;
use Prospecter\Core\Booking\Application\BookingPage\ConsultMyBookingPage\ConsultMyBookingPage;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads my booking page as the API shows it, on my clock. A command returns nothing, so a controller calls this reader
 * after the command to answer with the fresh resource.
 */
final readonly class MyBookingPageReader
{
    private const string UTC = 'UTC';

    public function __construct(
        #[Target]
        private QueryHandler $consultMyBookingPage,
        private Links $links,
        private ClockInterface $clock,
    ) {
    }

    public function read(string $me, ?string $timeZone = null): BookingPageResource
    {
        $presenter = new BookingPageResourcePresenter($this->links);
        $this->consultMyBookingPage->__invoke(new ConsultMyBookingPage($me, $timeZone ?? self::UTC, $this->clock->now()), $presenter);

        return $presenter->resource;
    }
}
