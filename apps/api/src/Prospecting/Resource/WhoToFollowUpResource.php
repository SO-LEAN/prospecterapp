<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * The organizations of the member's account to follow up: the missed calls first, the oldest first, then the
 * organizations quiet for the longest.
 */
final readonly class WhoToFollowUpResource
{
    /**
     * @param list<OrganizationToFollowUpResource> $items
     */
    public function __construct(
        #[OA\Property(description: 'The days without an exchange held after which an organization without a next step is to follow up')]
        public int $quietForDays,
        public array $items,
        #[SerializedName('_links')]
        public WhoToFollowUpLinksResource $links,
    ) {
    }
}
