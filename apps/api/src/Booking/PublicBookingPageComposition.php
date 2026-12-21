<?php

declare(strict_types=1);

namespace App\Booking;

use App\Booking\Resource\PublicBookingPageResource;
use App\Booking\Resource\PublicHostResource;
use App\Shared\ImageResourceFactory;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingPage;
use Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingPage\KeptPublicBookingPage;
use Prospecter\Core\Booking\Application\PublicLink\ViewPublicBookingPage\ViewPublicBookingPage;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * The booking page that a public link leads to (ADR 0217): Booking says whether the link offers slots, and which, and
 * names its host by their id. `PublicHostComposition` says who the host is.
 */
final readonly class PublicBookingPageComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $viewPublicBookingPage,
        private PublicHostComposition $hosts,
        private ClockInterface $clock,
        private ImageResourceFactory $images,
    ) {
    }

    public function read(string $code): PublicBookingPageResource
    {
        $page = $this->pageOf($code);

        return new PublicBookingPageResource($page->open, null === $page->hostId ? null : $this->hostOf($page->hostId), $page->channels, $page->timeZone, $page->days, $page->slotMinutes);
    }

    private function pageOf(string $code): PublicBookingPage
    {
        if (PublicBookingRoutes::isOversized($code)) {
            return PublicBookingPage::unavailable();
        }

        $kept = new KeptPublicBookingPage();
        $this->viewPublicBookingPage->__invoke(new ViewPublicBookingPage($code, $this->clock->now()), $kept);

        return $kept->page ?? throw new \LogicException('The page was not presented');
    }

    private function hostOf(string $hostId): PublicHostResource
    {
        $host = $this->hosts->of($hostId);

        return new PublicHostResource($host->firstName, $host->lastName, $this->images->create($host->pictureUrl), $host->organization, $this->images->create($host->organizationLogoUrl));
    }
}
