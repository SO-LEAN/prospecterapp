<?php

declare(strict_types=1);

namespace App\Tags\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ChosenTagsQuery
{
    private const string SEPARATOR = ',';

    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 200)]
        #[OA\Property(description: 'The chosen tags, 1 to 5. Give their names without their mark, separated by commas', example: 'IT_SERVICES_FIRM,EMAIL')]
        public string $tags = '',
        #[Assert\Length(max: 200)]
        public ?string $after = null,
    ) {
    }

    /**
     * @return list<string>
     */
    public function chosen(): array
    {
        return explode(self::SEPARATOR, $this->tags);
    }
}
