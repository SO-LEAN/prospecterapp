<?php

declare(strict_types=1);

namespace App\Campaigning\Resource;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Every campaign of the team, newest first, each with the count of contacts it targets (ADR 0144), and the variables a
 * message can hold, listed before any campaign exists.
 */
final readonly class CampaignListResource
{
    /**
     * @param list<CampaignResource> $items
     * @param list<string>           $messageVariables
     */
    public function __construct(
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: CampaignResource::class)))]
        public array $items,
        #[OA\Property(description: 'The names of the variables a campaign\'s message can hold. Each one goes between braces in the message: `{firstName}`', type: 'array', items: new OA\Items(type: 'string'))]
        public array $messageVariables,
        #[SerializedName('_links')]
        public CampaignListLinksResource $links,
    ) {
    }
}
