<?php

declare(strict_types=1);

namespace App\Me\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * My account's sales calendar over a period: the public holidays of its region and the likely bridges, by day.
 */
final readonly class SalesCalendarResource
{
    /**
     * @param list<PublicHolidayResource> $publicHolidays
     * @param list<LikelyBridgeResource>  $likelyBridges
     */
    public function __construct(
        #[OA\Property(description: 'The public holidays the account\'s region observes', enum: ['national', 'alsaceMoselle'])]
        public string $holidayCalendar,
        public array $publicHolidays,
        public array $likelyBridges,
        #[SerializedName('_links')]
        public SalesCalendarLinksResource $links,
    ) {
    }
}
