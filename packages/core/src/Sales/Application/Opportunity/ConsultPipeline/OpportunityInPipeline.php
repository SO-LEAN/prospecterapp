<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline;

/**
 * An open opportunity as its stage shows it. It names its interlocutor by id only: PersonalData says who they are.
 */
final readonly class OpportunityInPipeline
{
    /**
     * @param int|null $dailyRate       in euro cents
     * @param int|null $estimatedAmount in euro cents
     * @param int      $daysInStage     the days since it entered its stage, on the reader's clock
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $organizationId,
        public string $organizationName,
        public ?string $interlocutorId,
        public ?int $dailyRate,
        public ?int $estimatedAmount,
        public int $daysInStage,
    ) {
    }
}
