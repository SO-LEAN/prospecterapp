<?php

declare(strict_types=1);

namespace App\Booking;

use App\Booking\Resource\BookingPageResource;
use App\Shared\Links;
use Prospecter\Core\Booking\Application\BookingPage\ViewMyBookingPage\ViewMyBookingPage;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class MyBookingPageReader
{
    private const string UTC = 'UTC';

    public function __construct(
        #[Target]
        private QueryHandler $viewMyBookingPage,
        private Links $links,
        private ClockInterface $clock,
    ) {
    }

    public function read(string $me, ?string $timeZone = null): BookingPageResource
    {
        $presenter = new BookingPageResourcePresenter($this->links);
        $this->viewMyBookingPage->__invoke(new ViewMyBookingPage($me, $timeZone ?? self::UTC, $this->clock->now()), $presenter);

        return $presenter->resource;
    }
}
