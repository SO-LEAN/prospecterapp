<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use OpenApi\Attributes as OA;

final readonly class ComparedFieldResource
{
    public function __construct(
        #[OA\Property(enum: ['corporateName', 'legalForm', 'siret', 'address'])]
        public string $field,
        #[OA\Property(description: 'What the organization records. An address is on one line, without its country', example: 'Safran')]
        public ?string $inProspecter,
        #[OA\Property(description: 'What the directory gives', example: 'SAFRAN')]
        public string $inDirectory,
        #[OA\Property(description: '`caseOnly` when the values differ only by case, accents, spaces or punctuation', enum: ['none', 'caseOnly', 'toAdd', 'toReplace'])]
        public string $difference,
    ) {
    }
}
