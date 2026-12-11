<?php

declare(strict_types=1);

namespace App\Opportunities\Input;

use App\Opportunities\Resource\OpportunityResource;
use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class LossInput
{
    public const int MAX_COMMENT = 500;

    public function __construct(
        #[OA\Property(description: 'Why it is lost', enum: OpportunityResource::LOSS_REASONS)]
        public ?string $reason = null,
        #[Assert\Length(max: self::MAX_COMMENT)]
        #[OA\Property(description: 'What the member says about it')]
        public ?string $comment = null,
    ) {
    }
}
