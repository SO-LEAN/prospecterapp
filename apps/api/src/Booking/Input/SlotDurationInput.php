<?php

declare(strict_types=1);

namespace App\Booking\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SlotDurationInput
{
    public function __construct(
        #[Assert\NotNull]
        #[Assert\Choice(choices: [15, 30, 60])]
        #[OA\Property(description: 'How long each slot lasts, in minutes', enum: [15, 30, 60])]
        public ?int $minutes = null,
    ) {
    }
}
