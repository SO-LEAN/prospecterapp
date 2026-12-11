<?php

declare(strict_types=1);

namespace App\Opportunities\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The reader's time zone, which counts the days in a stage, and the opportunity after which a stage continues.
 */
final readonly class PipelineQuery
{
    public function __construct(
        #[Assert\Timezone]
        #[OA\Property(description: 'The reader\'s time zone, by its name in the time zone database. UTC by default.', example: 'Europe/Paris')]
        public ?string $timeZone = null,
        #[Assert\Uuid]
        #[OA\Property(description: 'The last opportunity a stage showed: that stage continues after it. A stage\'s `next` link gives it')]
        public ?string $after = null,
    ) {
    }
}
