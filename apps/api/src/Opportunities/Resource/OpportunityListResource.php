<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

/** An organization's or a contact's opportunities: the open ones, the last opened first, then the closed ones, the last closed first. */
final readonly class OpportunityListResource
{
    /**
     * @param list<ListedOpportunityResource> $items
     */
    public function __construct(
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: ListedOpportunityResource::class)))]
        public array $items,
        #[SerializedName('_links')]
        public OpportunityListLinksResource $links,
    ) {
    }
}
