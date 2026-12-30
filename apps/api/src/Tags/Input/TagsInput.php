<?php

declare(strict_types=1);

namespace App\Tags\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class TagsInput
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        #[Assert\Count(min: 1)]
        #[Assert\All([new Assert\Type('string')])]
        #[OA\Property(description: 'Each tag is written one way: `Café owners` is #CAFE_OWNERS', example: ['#IT_SERVICES_FIRM', 'Café owners'])]
        public array $tags = [],
    ) {
    }
}
