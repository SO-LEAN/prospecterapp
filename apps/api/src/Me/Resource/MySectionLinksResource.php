<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;
use OpenApi\Attributes as OA;

/**
 * The sections my roles let me reach. My account's composition copies them into `AccountLinksResource` (ADR 0251).
 */
final readonly class MySectionLinksResource
{
    public function __construct(
        public ?LinkResource $dashboard = null,
        public ?LinkResource $organizations = null,
        public ?LinkResource $contacts = null,
        public ?LinkResource $calendar = null,
        public ?LinkResource $campaigns = null,
        public ?LinkResource $toDos = null,
        #[OA\Property(description: 'The open opportunities by stage (ADR 0263)', nullable: false)]
        public ?LinkResource $pipeline = null,
        #[OA\Property(description: 'The sign-ups the super administrator validates (ADR 0262)', nullable: false)]
        public ?LinkResource $signUps = null,
        #[OA\Property(description: 'The members whose place the super administrator takes (ADR 0262)', nullable: false)]
        public ?LinkResource $members = null,
        #[OA\Property(description: 'Take the school holidays from the National Education now, for every account', nullable: false)]
        #[Offers('api_school_holidays_synchronize')]
        public ?LinkResource $synchronizeSchoolHolidays = null,
    ) {
    }
}
