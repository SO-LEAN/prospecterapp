<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline;

/**
 * An open opportunity as its stage shows it. It names its interlocutor by id only: PersonalData says who they are.
 */
final readonly class OpportunityInPipeline
{
    /**
     * @param int|null     $dailyRate       in euro cents
     * @param int|null     $estimatedAmount in euro cents
     * @param int          $daysInStage     the days since it entered its stage, on the reader's clock
     * @param int|null     $daysAsleep      the days since its last activity, on the reader's clock, once it sleeps
     * @param list<string> $possibleIntents the names of the intents its state allows (`MoveOpportunity`,
     *                                      `WinOpportunity`, `LoseOpportunity`, `ReviseOpportunity`, `EraseOpportunity`,
     *                                      `LinkExchange`, `UnlinkExchange`)
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $organizationId,
        public ?string $interlocutorId,
        public ?int $dailyRate,
        public ?int $estimatedAmount,
        public int $daysInStage,
        public array $possibleIntents,
        public ?int $daysAsleep,
    ) {
    }
}
