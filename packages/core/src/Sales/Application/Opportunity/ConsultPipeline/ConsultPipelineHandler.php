<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Application\Opportunity\ConsultPipeline;

use Prospecter\Core\Sales\Application\Opportunity\OpportunitySheet;
use Prospecter\Core\Sales\Application\Opportunity\SleepingDays;
use Prospecter\Core\Sales\Application\Port\OpportunitySheetRetriever;
use Prospecter\Core\Sales\Domain\Model\OpportunityStage;
use Prospecter\Core\Sales\Domain\Port\Sellers;
use Prospecter\Core\Sales\Domain\Rule\Asleep;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultPipelineHandler implements QueryHandler
{
    private const int PER_STAGE = 20;

    public function __construct(
        private OpportunitySheetRetriever $opportunities,
        private Sellers $sellers,
        private SleepingDays $sleepingDays,
    ) {
    }

    public function __invoke(ConsultPipeline $query, ConsultPipelineOutput $output): void
    {
        $accountId = $this->sellers->accountOf(new MemberId($query->memberId));
        $open = $this->opportunities->openOf($accountId);
        $daysAsleep = $this->sleepingDays->of($accountId, $open, $query->at, Asleep::AFTER_DAYS);

        $output->present(new Pipeline(array_map(static fn (OpportunityStage $stage): PipelineStage => self::stageOf($stage, $open, $daysAsleep, $query), OpportunityStage::cases())));
    }

    /**
     * The last one to enter the stage comes first, the newest one first among those entered at once. A slice shows the first ones, or those after the one the query
     * names when the stage holds it, and names the last one shown when more follow it.
     *
     * @param list<OpportunitySheet> $open
     * @param array<string, int>     $daysAsleep by opportunity id, those that sleep
     */
    private static function stageOf(OpportunityStage $stage, array $open, array $daysAsleep, ConsultPipeline $query): PipelineStage
    {
        $inStage = array_filter($open, static fn (OpportunitySheet $opportunity): bool => $opportunity->stage === $stage->value);
        usort($inStage, static fn (OpportunitySheet $one, OpportunitySheet $other): int => [self::enteredItsStageAt($other), $other->id] <=> [self::enteredItsStageAt($one), $one->id]);
        $first = self::rankAfter($query->after, $inStage);
        $slice = array_slice($inStage, $first, self::PER_STAGE);

        return new PipelineStage(
            $stage->value,
            count($inStage),
            array_sum(array_map(static fn (OpportunitySheet $opportunity): int => $opportunity->estimatedAmount ?? 0, $inStage)),
            array_map(static fn (OpportunitySheet $opportunity): OpportunityInPipeline => self::shown($opportunity, $query->at, $daysAsleep[$opportunity->id] ?? null), $slice),
            count($inStage) > $first + count($slice) ? array_last($slice)?->id : null,
        );
    }

    /**
     * The rank that follows the opportunity, or the first one when the stage does not hold it.
     *
     * @param list<OpportunitySheet> $inStage
     */
    private static function rankAfter(?string $opportunity, array $inStage): int
    {
        $rank = array_find_key($inStage, static fn (OpportunitySheet $shown): bool => $shown->id === $opportunity);

        return null === $rank ? 0 : $rank + 1;
    }

    private static function shown(OpportunitySheet $opportunity, \DateTimeImmutable $at, ?int $daysAsleep): OpportunityInPipeline
    {
        return new OpportunityInPipeline(
            id: $opportunity->id,
            name: $opportunity->name,
            organizationId: $opportunity->organizationId,
            interlocutorId: $opportunity->interlocutorId,
            dailyRate: $opportunity->dailyRate,
            estimatedAmount: $opportunity->estimatedAmount,
            daysInStage: self::daysInStage($opportunity, $at),
            possibleIntents: $opportunity->possibleIntents,
            daysAsleep: $daysAsleep,
        );
    }

    /**
     * The days between the day it entered its stage and the day of the reading, both on the reader's clock.
     */
    private static function daysInStage(OpportunitySheet $opportunity, \DateTimeImmutable $at): int
    {
        $dayOf = static fn (\DateTimeImmutable $moment): \DateTimeImmutable => $moment->setTimezone($at->getTimezone())->setTime(0, 0);

        return (int) $dayOf(self::enteredItsStageAt($opportunity))->diff($dayOf($at))->days;
    }

    private static function enteredItsStageAt(OpportunitySheet $opportunity): \DateTimeImmutable
    {
        return array_last($opportunity->stages)->enteredAt ?? throw new \LogicException('An opportunity has entered a stage');
    }
}
