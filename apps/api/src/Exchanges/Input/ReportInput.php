<?php

declare(strict_types=1);

namespace App\Exchanges\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReportInput
{
    public function __construct(
        #[OA\Property(format: 'date-time', description: 'When it really took place, never in the future. The planned moment when left out')]
        public ?\DateTimeImmutable $occurredAt = null,
        #[Assert\Length(max: CorrectionInput::MAX_TEXT)]
        #[OA\Property(description: 'Its report, which replaces its agenda')]
        public ?string $text = null,
    ) {
    }
}
