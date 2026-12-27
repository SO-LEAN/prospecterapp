<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

final readonly class DirectoryComparisonResource
{
    /**
     * @param list<ComparedFieldResource> $fields
     */
    public function __construct(
        #[OA\Property(description: 'The establishment compared, with its address\'s parts to send back as they are')]
        public EstablishmentResource $establishment,
        #[OA\Property(description: 'The fields the directory gives, in the order of the organization\'s sheet', type: 'array', items: new OA\Items(ref: new Model(type: ComparedFieldResource::class)))]
        public array $fields,
    ) {
    }
}
