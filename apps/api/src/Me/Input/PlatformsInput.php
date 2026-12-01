<?php

declare(strict_types=1);

namespace App\Me\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class PlatformsInput
{
    /**
     * @param list<string>|null $platforms
     */
    public function __construct(
        #[Assert\NotNull]
        #[Assert\All([new Assert\Type('string')])]
        #[OA\Property(description: 'The addresses of my platforms, in my order. An empty list removes them all.', type: 'array', items: new OA\Items(type: 'string'), example: ['https://www.malt.fr/'])]
        public ?array $platforms = null,
    ) {
    }
}
