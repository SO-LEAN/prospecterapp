<?php

declare(strict_types=1);

namespace App\Tags\Resource;

use OpenApi\Attributes as OA;

final readonly class InheritedTagResource
{
    /**
     * @param list<string> $from
     */
    public function __construct(
        #[OA\Property(description: 'Written with its `#`', example: '#IT_SERVICES_FIRM')]
        public string $name,
        #[OA\Property(description: 'The organizations it comes from, sorted by id', items: new OA\Items(type: 'string', format: 'uuid'))]
        public array $from,
        #[OA\Property(description: 'Set by where those organizations are: their big city, department or region')]
        public bool $geographic,
    ) {
    }

    /**
     * @param array{name: string, from: list<string>, geographic: bool} $inherited
     */
    public static function of(array $inherited): self
    {
        return new self($inherited['name'], $inherited['from'], $inherited['geographic']);
    }
}
