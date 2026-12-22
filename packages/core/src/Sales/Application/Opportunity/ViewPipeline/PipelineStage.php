<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ViewPipeline;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;

/**
 * A stage of the pipeline: how many open opportunities it holds, what they are worth, and a slice of them.
 */
final readonly class PipelineStage
{
    private const int PER_STAGE = 20;

    /**
     * @param string                 $stage           `discovery`, `qualification`, `proposal`, `clientInterviews`
     *                                                or `negotiation`
     * @param int                    $estimatedAmount the sum of its opportunities' estimated amounts, in euro cents
     * @param list<OpportunitySheet> $opportunities   the last one to enter the stage first
     * @param string|null            $next            the last opportunity shown, when more follow it
     */
    private function __construct(
        public string $stage,
        public int $count,
        public int $estimatedAmount,
        public array $opportunities,
        public ?string $next,
    ) {
    }

    /**
     * The slice shows the first ones, or those after the given one when the stage holds it.
     *
     * @param list<OpportunitySheet> $open
     */
    public static function of(OpportunityStage $stage, array $open, ?string $after): self
    {
        $inStage = self::lastEnteredFirst(array_values(array_filter($open, static fn (OpportunitySheet $opportunity): bool => $opportunity->stage === $stage->value)));
        $first = self::rankAfter($after, $inStage);
        $slice = array_slice($inStage, $first, self::PER_STAGE);

        return new self(
            $stage->value,
            count($inStage),
            array_sum(array_map(static fn (OpportunitySheet $opportunity): int => $opportunity->estimatedAmount ?? 0, $inStage)),
            $slice,
            count($inStage) > $first + count($slice) ? array_last($slice)?->id : null,
        );
    }

    /**
     * The newest one first among those entered at once.
     *
     * @param list<OpportunitySheet> $inStage
     *
     * @return list<OpportunitySheet>
     */
    private static function lastEnteredFirst(array $inStage): array
    {
        usort($inStage, static fn (OpportunitySheet $one, OpportunitySheet $other): int => [$other->enteredItsStageAt(), $other->id] <=> [$one->enteredItsStageAt(), $one->id]);

        return $inStage;
    }

    /**
     * @param list<OpportunitySheet> $inStage
     */
    private static function rankAfter(?string $opportunity, array $inStage): int
    {
        $rank = array_find_key($inStage, static fn (OpportunitySheet $shown): bool => $shown->id === $opportunity);

        return null === $rank ? 0 : $rank + 1;
    }
}
