<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * A business opportunity that an account declares: how it ended, won or lost for a reason, and each stage it went
 * through and left. A stage it still stands in does not count yet.
 */
final readonly class OpportunityFact implements Fact
{
    private const string WON = 'won';
    private const string LOST = 'lost';

    /**
     * @param list<StagePassage> $passages
     */
    public function __construct(
        public AccountId $accountId,
        public OpportunityId $id,
        public int $revision,
        public bool $present,
        public array $passages = [],
        public ?string $outcome = null,
        public ?string $lossReason = null,
    ) {
    }

    public function contribution(): FiguresChange
    {
        if (!$this->present) {
            return FiguresChange::none();
        }

        return new FiguresChange(
            wonOpportunities: self::WON === $this->outcome ? 1 : 0,
            lostOpportunities: self::LOST === $this->outcome ? 1 : 0,
            lossReasons: null === $this->lossReason ? [] : [$this->lossReason => 1],
            secondsByStage: $this->byStage(static fn (StagePassage $passage): int => $passage->seconds),
            passagesByStage: $this->byStage(static fn (StagePassage $passage): int => 1),
        );
    }

    /**
     * @param \Closure(StagePassage): int $figure what a passage adds to its stage
     *
     * @return array<string, int>
     */
    private function byStage(\Closure $figure): array
    {
        $byStage = [];

        foreach ($this->passages as $passage) {
            $byStage[$passage->stage] = ($byStage[$passage->stage] ?? 0) + $figure($passage);
        }

        return $byStage;
    }
}
