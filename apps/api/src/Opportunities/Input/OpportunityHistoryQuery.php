<?php

declare(strict_types=1);

namespace App\Opportunities\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The history's filters: the outcome and the period. The period's days are read in the reader's time zone. `after`
 * names the last opportunity shown, and the next slice starts after it.
 */
final readonly class OpportunityHistoryQuery
{
    public function __construct(
        #[Assert\Choice(choices: ['won', 'lost'])]
        #[OA\Property(description: 'Only the won ones, or only the lost ones. Both by default.', enum: ['won', 'lost'])]
        public ?string $outcome = null,
        #[Assert\Date]
        #[OA\Property(description: 'The period\'s first day, `Y-m-d`, from its start on the reader\'s clock', format: 'date')]
        public ?string $from = null,
        #[Assert\Date]
        #[OA\Property(description: 'The period\'s last day, `Y-m-d`, to its end on the reader\'s clock', format: 'date')]
        public ?string $to = null,
        #[Assert\Timezone]
        #[OA\Property(description: 'The reader\'s time zone, by its name in the time zone database. UTC by default.', example: 'Europe/Paris')]
        public ?string $timeZone = null,
        #[Assert\Uuid]
        #[OA\Property(description: 'The last opportunity the history showed: it goes on after it. The `next` link gives it')]
        public ?string $after = null,
    ) {
    }
}
