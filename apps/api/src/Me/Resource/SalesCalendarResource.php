<?php

declare(strict_types=1);

namespace App\Me\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class SalesCalendarResource
{
    /**
     * @param list<PublicHolidayResource>  $publicHolidays
     * @param list<LikelyBridgeResource>   $likelyBridges
     * @param list<SchoolHolidaysResource> $schoolHolidays
     */
    public function __construct(
        #[OA\Property(description: 'The public holidays the account\'s region observes', enum: ['national', 'alsaceMoselle'])]
        public string $holidayCalendar,
        public array $publicHolidays,
        public array $likelyBridges,
        #[OA\Property(description: 'Every zone\'s school holidays that overlap the period, from the last synchronization with the National Education')]
        public array $schoolHolidays,
        #[SerializedName('_links')]
        public SalesCalendarLinksResource $links,
    ) {
    }
}
